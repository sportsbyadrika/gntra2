<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Assessments;
use App\Auth;
use App\Db;
use App\HttpError;
use App\People;
use App\Report;
use App\Scoring;
use App\View;

final class Lead
{
    private static function uid(): int
    {
        return (int) Auth::id();
    }

    // ---------------------------------------------------------------- dashboard

    public static function dashboard(): void
    {
        $all = People::find(['user' => (string) self::uid()]);
        $modules = self::modulesTree();
        if (!$all && !array_filter(array_column($modules, 'subs'))) {
            redirect('/modules');
        }
        $filters = ['status' => query('status'), 'category' => query('category'), 'role' => query('role'), 'module' => query('module'), 'q' => query('q')];
        $shown = array_filter($filters) ? People::find(['user' => (string) self::uid()] + $filters) : $all;

        $answers = People::answers(array_column($all, 'assessment_id'));
        $missing = [];
        foreach ($all as $p) {
            if ($p['status'] !== 'submitted') {
                $missing[$p['id']] = Scoring::missing($answers[$p['assessment_id']], $p['evidence'], $p['recommendation'], $p['category']);
            }
        }
        View::show('lead/dashboard', [
            'title'   => 'Dashboard',
            'nav'     => 'dashboard',
            'counts'  => People::counts($all),
            'people'  => $shown,
            'answers' => $answers,
            'missing' => $missing,
            'ready'   => array_values(array_filter($all, static fn ($p) => ($missing[$p['id']] ?? null) === [])),
            'filters' => $filters,
            'modules' => $modules,
            'roles'   => People::roles(),
        ]);
    }

    // ---------------------------------------------------------------- modules

    private static function modulesTree(): array
    {
        $modules = [];
        foreach (Db::all('SELECT * FROM modules WHERE user_id = ? ORDER BY name', [self::uid()]) as $m) {
            $modules[$m['id']] = $m + ['subs' => []];
        }
        $subs = Db::all(
            'SELECT s.*, (SELECT COUNT(*) FROM personnel p WHERE p.sub_module_id = s.id) AS people
             FROM sub_modules s JOIN modules m ON m.id = s.module_id WHERE m.user_id = ? ORDER BY s.name',
            [self::uid()]
        );
        foreach ($subs as $s) {
            $modules[$s['module_id']]['subs'][] = $s;
        }
        return $modules;
    }

    public static function modules(): void
    {
        View::show('lead/modules', [
            'title'   => 'Modules and Sub-Modules',
            'nav'     => 'modules',
            'modules' => self::modulesTree(),
            'people'  => (int) Db::value('SELECT COUNT(*) FROM personnel WHERE user_id = ?', [self::uid()]),
        ]);
    }

    private static function ownModule(int $id): array
    {
        return Db::row('SELECT * FROM modules WHERE id = ? AND user_id = ?', [$id, self::uid()]) ?? throw new HttpError(404);
    }

    private static function ownSubModule(int $id): array
    {
        return Db::row('SELECT s.* FROM sub_modules s JOIN modules m ON m.id = s.module_id WHERE s.id = ? AND m.user_id = ?', [$id, self::uid()])
            ?? throw new HttpError(404);
    }

    /** Runs a save on the modules page and turns a duplicate name into a message. */
    private static function saveModulePart(string $problem, callable $save, string $done): never
    {
        if ($problem !== '') {
            flash('error', $problem);
            redirect('/modules');
        }
        try {
            $save();
            flash('success', $done);
        } catch (\PDOException $x) {
            if (!Db::isDuplicate($x)) {
                throw $x;
            }
            flash('error', 'That name is already in the list.');
        }
        redirect('/modules');
    }

    public static function addModule(): void
    {
        $name = input('name', 120);
        self::saveModulePart(
            $name === '' ? 'Enter the module name.' : '',
            static fn () => Db::run('INSERT INTO modules (user_id, name) VALUES (?,?)', [self::uid(), $name]),
            'Module added. Now add its sub-modules.'
        );
    }

    public static function renameModule(int $id): void
    {
        self::ownModule($id);
        $name = input('name', 120);
        self::saveModulePart(
            $name === '' ? 'Enter the module name.' : '',
            static fn () => Db::run('UPDATE modules SET name = ? WHERE id = ?', [$name, $id]),
            'Module updated.'
        );
    }

    public static function deleteModule(int $id): void
    {
        self::ownModule($id);
        $inUse = Db::value('SELECT COUNT(*) FROM sub_modules WHERE module_id = ?', [$id]) > 0;
        self::saveModulePart(
            $inUse ? 'Remove its sub-modules first.' : '',
            static fn () => Db::run('DELETE FROM modules WHERE id = ?', [$id]),
            'Module removed.'
        );
    }

    public static function addSubModule(int $moduleId): void
    {
        self::ownModule($moduleId);
        $name = input('name', 120);
        $lead = input('lead_name', 120);
        self::saveModulePart(
            $name === '' || $lead === '' ? 'Enter both the sub-module name and its lead.' : '',
            static fn () => Db::run('INSERT INTO sub_modules (module_id, name, lead_name) VALUES (?,?,?)', [$moduleId, $name, $lead]),
            'Sub-module added.'
        );
    }

    public static function updateSubModule(int $id): void
    {
        self::ownSubModule($id);
        $name = input('name', 120);
        $lead = input('lead_name', 120);
        self::saveModulePart(
            $name === '' || $lead === '' ? 'Enter both the sub-module name and its lead.' : '',
            static fn () => Db::run('UPDATE sub_modules SET name = ?, lead_name = ? WHERE id = ?', [$name, $lead, $id]),
            'Sub-module updated.'
        );
    }

    public static function deleteSubModule(int $id): void
    {
        self::ownSubModule($id);
        $inUse = Db::value('SELECT COUNT(*) FROM personnel WHERE sub_module_id = ?', [$id]) > 0;
        self::saveModulePart(
            $inUse ? 'This sub-module has personnel. Move or remove them first.' : '',
            static fn () => Db::run('DELETE FROM sub_modules WHERE id = ?', [$id]),
            'Sub-module removed.'
        );
    }

    // ---------------------------------------------------------------- personnel

    private static function personForm(array $person, string $error = ''): void
    {
        $modules = array_filter(self::modulesTree(), static fn ($m) => $m['subs']);
        if (!$modules) {
            flash('info', 'Add a module and at least one sub-module before adding personnel.');
            redirect('/modules');
        }
        if ($error !== '') {
            http_response_code(422);
        }
        View::show('lead/person', [
            'title'   => empty($person['id']) ? 'Add personnel' : 'Edit personnel',
            'nav'     => 'person',
            'person'  => $person,
            'error'   => $error,
            'modules' => $modules,
            'roles'   => People::roles(),
        ]);
    }

    /** @return array{0: array, 1: string} the values and a problem, if any */
    private static function readPerson(): array
    {
        $v = [
            'category'      => input('category', 20),
            'role_id'       => (int) input('role_id', 3),
            'sub_module_id' => (int) input('sub_module_id', 9),
            'name'          => input('name', 120),
            'staff_code'    => input('staff_code', 50),
            'designation'   => input('designation', 120),
            'main_work'     => input('main_work', 250),
            'agency'        => input('agency', 150),
        ];
        if (!isset(Scoring::RECOMMENDATIONS[$v['category']])) {
            return [$v, 'Choose Empanelled or On-role (IKM Employees).'];
        }
        if ($v['category'] !== 'empanelled') {
            $v['agency'] = '';
        }
        $role = Db::row('SELECT * FROM roles WHERE id = ?', [$v['role_id']]);
        if (!$role) {
            return [$v, 'Choose a role.'];
        }
        if (!$role['allows_' . $v['category']]) {
            return [$v, $role['label'] . ' is not available for ' . category_label($v['category']) . ' staff.'];
        }
        $sub = Db::row('SELECT s.id FROM sub_modules s JOIN modules m ON m.id = s.module_id WHERE s.id = ? AND m.user_id = ?', [$v['sub_module_id'], self::uid()]);
        if (!$sub) {
            return [$v, 'Choose a sub-module from the list.'];
        }
        return [$v, $v['name'] === '' ? 'Enter the name.' : ''];
    }

    public static function newPerson(): void
    {
        self::personForm(['category' => query('category') ?: 'empanelled', 'sub_module_id' => (int) query('sub_module'), 'role_id' => (int) query('role')]);
    }

    public static function addPerson(): void
    {
        [$v, $error] = self::readPerson();
        if ($error !== '') {
            self::personForm($v, $error);
            return;
        }
        Db::transaction(static function () use ($v): void {
            Db::run(
                'INSERT INTO personnel (user_id, category, role_id, sub_module_id, name, staff_code, designation, main_work, agency) VALUES (?,?,?,?,?,?,?,?,?)',
                [self::uid(), ...array_values($v)]
            );
            Db::run('INSERT INTO assessments (personnel_id) VALUES (?)', [Db::lastId()]);
        });
        flash('success', $v['name'] . ' has been added.');
        if (input('next', 10) === 'another') {
            redirect('/personnel/new', ['category' => $v['category'], 'role' => $v['role_id'], 'sub_module' => $v['sub_module_id']]);
        }
        redirect('/dashboard');
    }

    public static function editPerson(int $id): void
    {
        $person = People::get($id, self::uid());
        if ($person['status'] === 'submitted') {
            throw new HttpError(409, 'The details cannot be changed because the assessment has been submitted.');
        }
        self::personForm($person);
    }

    public static function updatePerson(int $id): void
    {
        $person = People::get($id, self::uid());
        [$v, $error] = self::readPerson();
        $roleChanged = $v['role_id'] !== (int) $person['role_id'];
        if ($error === '' && $roleChanged && $person['answered'] > 0 && input('confirm_role', 1) !== '1') {
            $error = 'Changing the role removes the answers to the questions that are different for the new role. Tick the box to confirm, then save again.';
        }
        if ($error !== '') {
            self::personForm($v + $person + ['ask_role' => $roleChanged && $person['answered'] > 0], $error);
            return;
        }
        Db::transaction(static function () use ($id, $v, $person, $roleChanged): void {
            $a = Assessments::assertOpen($id, self::uid());
            Db::run(
                'UPDATE personnel SET category=?, role_id=?, sub_module_id=?, name=?, staff_code=?, designation=?, main_work=?, agency=? WHERE id=?',
                [...array_values($v), $id]
            );
            if ($roleChanged) {
                Assessments::clearChangedAnswers((int) $a['id'], (int) $person['role_id'], $v['role_id']);
            }
            if ($a['recommendation'] !== null && !in_array($a['recommendation'], Scoring::RECOMMENDATIONS[$v['category']], true)) {
                Db::run('UPDATE assessments SET recommendation = NULL WHERE id = ?', [$a['id']]);
            }
            if ($a['status'] === 'ongoing') {
                Assessments::refreshStatus((int) $a['id']);
            }
        });
        flash('success', 'Details of ' . $v['name'] . ' have been updated.');
        redirect('/dashboard');
    }

    public static function deletePerson(int $id): void
    {
        Db::transaction(static function () use ($id): void {
            Assessments::assertOpen($id, self::uid());
            Db::run('DELETE FROM personnel WHERE id = ?', [$id]);
            audit('personnel_removed', 'Personnel ID ' . $id);
        });
        flash('success', 'The person has been removed.');
        redirect('/dashboard');
    }

    // ---------------------------------------------------------------- assessment

    public static function assessment(int $id): void
    {
        $person = People::get($id, self::uid());
        $ids = array_column(People::find(['user' => (string) self::uid()]), 'id');
        $at = (int) array_search($id, array_map('intval', $ids), true);
        $answers = People::answers([$person['assessment_id']])[$person['assessment_id']];
        View::show('assessment', [
            'title'     => $person['name'],
            'nav'       => 'dashboard',
            'person'    => $person,
            'questions' => People::questions($person),
            'answers'   => $answers,
            'result'    => Scoring::calculate($answers),
            'missing'   => Scoring::missing($answers, $person['evidence'], $person['recommendation'], $person['category']),
            'editable'  => $person['status'] !== 'submitted',
            'previous'  => $ids[$at - 1] ?? null,
            'next'      => $ids[$at + 1] ?? null,
        ]);
    }

    public static function saveAnswer(int $id): void
    {
        json_out(['ok' => true] + Assessments::saveAnswer($id, self::uid(), (int) input('number', 2), input('value', 2)));
    }

    public static function saveRemark(int $id): void
    {
        json_out(['ok' => true] + Assessments::saveRemark($id, self::uid(), input('field', 20), input('value', 4000)));
    }

    public static function submit(int $id): void
    {
        $person = People::get($id, self::uid());
        try {
            Assessments::submit($id, self::uid());
            flash('success', 'The assessment of ' . $person['name'] . ' has been submitted. It can no longer be edited.');
        } catch (HttpError $x) {
            if ($x->status === 404) {
                throw $x;
            }
            flash('error', $person['name'] . ': ' . $x->getMessage());
        }
        redirect('/dashboard');
    }

    public static function report(int $id): void
    {
        Report::show(People::get($id, self::uid()), false);
    }

    public static function submitCompleted(): void
    {
        // Only the people shown in the confirmation box are submitted.
        $ids = array_unique(array_map('intval', is_array($_POST['ids'] ?? null) ? $_POST['ids'] : []));
        $done = 0;
        $failed = [];
        foreach ($ids as $id) {
            $person = People::get($id, self::uid());
            try {
                Assessments::submit($id, self::uid());
                $done++;
            } catch (HttpError) {
                $failed[] = $person['name'];
            }
        }
        if ($done) {
            flash('success', $done . ($done === 1 ? ' assessment has' : ' assessments have') . ' been submitted.');
        }
        if ($failed) {
            flash('error', 'Not submitted: ' . implode(', ', $failed) . '. Please check these assessments.');
        }
        redirect('/dashboard');
    }
}
