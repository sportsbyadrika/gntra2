<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Csv;
use App\Db;
use App\ExamSheet;
use App\View;

/** The admin sets up the written exams and sees the results. */
final class Exams
{
    public static function index(): void
    {
        View::show('admin/exams', ['title' => 'Exams', 'nav' => 'exams', 'exams' => ExamSheet::exams()]);
    }

    private static function form(array $exam, string $error = ''): void
    {
        if ($error !== '') {
            http_response_code(422);
        }
        $hasScores = !empty($exam['id']) && Db::value('SELECT COUNT(*) FROM exam_scores WHERE exam_id = ?', [$exam['id']]) > 0;
        View::show('admin/exam', ['title' => empty($exam['id']) ? 'Add exam' : 'Edit exam', 'nav' => 'exams', 'exam' => $exam, 'hasScores' => $hasScores, 'error' => $error]);
    }

    /** @return array{0: array, 1: string} values and the problem, if any */
    private static function read(): array
    {
        $v = [
            'name'         => input('name', 120),
            'series_count' => input('series_count', 3),
            'total_marks'  => input('total_marks', 7),
            'series_marks' => str_replace(' ', '', input('series_marks', 200)),
        ];
        $total = ExamSheet::hundredths($v['total_marks']);
        $limits = $v['series_marks'] === '' ? [] : array_map(ExamSheet::hundredths(...), explode(',', $v['series_marks']));
        $error = match (true) {
            $v['name'] === '' => 'Enter the name of the exam.',
            !ctype_digit($v['series_count']) || (int) $v['series_count'] < 1 || (int) $v['series_count'] > ExamSheet::MAX_SERIES => 'The number of series must be from 1 to ' . ExamSheet::MAX_SERIES . '.',
            !$total => 'The total marks must be a number above 0, with at most two decimal places.',
            in_array(null, $limits, true) || in_array(0, $limits, true) => 'Write the marks of each series as numbers separated by commas, for example 10,15,22,3.',
            $limits && count($limits) !== (int) $v['series_count'] => 'You entered marks for ' . count($limits) . " series, but the number of series is {$v['series_count']}.",
            $limits && array_sum($limits) !== $total => 'The marks of the series add up to ' . fmt_marks(array_sum($limits) / 100) . ", but the total marks are {$v['total_marks']}.",
            default => '',
        };
        if ($error === '') {
            $v['series_marks'] = implode(',', array_map(static fn ($m) => fmt_marks($m / 100), $limits));
        }
        return [$v, $error];
    }

    /** Runs a change and turns a repeated name into a message. */
    private static function store(callable $fn): string
    {
        try {
            return $fn();
        } catch (\PDOException $x) {
            if (!Db::isDuplicate($x)) {
                throw $x;
            }
            return 'There is already an exam with this name.';
        }
    }

    public static function create(): void
    {
        self::form([]);
    }

    public static function add(): void
    {
        [$v, $error] = self::read();
        if ($error === '') {
            $error = self::store(static function () use ($v): string {
                Db::run('INSERT INTO exams (name, series_count, total_marks, series_marks) VALUES (?,?,?,?)', array_values($v));
                return '';
            });
        }
        if ($error !== '') {
            self::form($v, $error);
            return;
        }
        audit('exam_created', "{$v['name']}: {$v['series_count']} series, {$v['total_marks']} marks");
        flash('success', 'The exam has been added. Officials can now enter scores.');
        redirect('/admin/exams');
    }

    public static function edit(int $id): void
    {
        self::form(ExamSheet::exam($id));
    }

    /** Scores already entered must still fit the changed exam. */
    private static function conflict(int $id, array $v, array $exam): string
    {
        $highest = Db::pairs('SELECT series, MAX(marks) FROM exam_scores WHERE exam_id = ? GROUP BY series', [$id]);
        if (!$highest) {
            return '';
        }
        if ((int) $v['series_count'] !== (int) $exam['series_count']) {
            return 'Scores have been entered, so the number of series cannot be changed.';
        }
        $top = Db::value('SELECT MAX(t.total) FROM (SELECT SUM(marks) AS total FROM exam_scores WHERE exam_id = ? GROUP BY employee_id) t', [$id]);
        if ((float) $top > (float) $v['total_marks']) {
            return 'An employee already has a total of ' . fmt_marks($top) . ', so the total marks cannot be less than that.';
        }
        foreach ($v['series_marks'] === '' ? [] : explode(',', $v['series_marks']) as $i => $limit) {
            if ((float) $highest[$i + 1] > (float) $limit) {
                return 'An employee already has ' . fmt_marks($highest[$i + 1]) . ' in series ' . ($i + 1) . ', so its marks cannot be less than that.';
            }
        }
        return '';
    }

    public static function update(int $id): void
    {
        ExamSheet::exam($id);
        [$v, $error] = self::read();
        if ($error === '') {
            $error = self::store(static fn (): string => Db::transaction(static function () use ($id, $v): string {
                $exam = ExamSheet::exam($id, true);
                $error = self::conflict($id, $v, $exam);
                if ($error === '') {
                    Db::run('UPDATE exams SET name = ?, series_count = ?, total_marks = ?, series_marks = ? WHERE id = ?', [...array_values($v), $id]);
                    audit('exam_updated', "{$v['name']}: {$v['series_count']} series, {$v['total_marks']} marks");
                }
                return $error;
            }));
        }
        if ($error !== '') {
            self::form(['id' => $id] + $v, $error);
            return;
        }
        flash('success', 'The exam has been saved.');
        redirect('/admin/exams');
    }

    public static function delete(int $id): void
    {
        $exam = ExamSheet::exam($id);
        try {
            Db::run('DELETE FROM exams WHERE id = ?', [$id]);
            audit('exam_deleted', $exam['name']);
            flash('success', 'The exam has been removed.');
        } catch (\PDOException $x) {
            if (!Db::isInUse($x)) {
                throw $x;
            }
            flash('error', 'This exam has scores and cannot be removed.');
        }
        redirect('/admin/exams');
    }

    public static function results(int $id): void
    {
        $data = ExamSheet::view($id);
        View::show('exam-sheet', ['title' => $data['exam']['name'], 'nav' => 'exams', 'editable' => false, 'path' => "/admin/exams/$id", 'back' => '/admin/exams', 'errors' => [], 'sent' => []] + $data);
    }

    public static function export(int $id): void
    {
        $exam = ExamSheet::exam($id);
        audit('exported', "Exam scores: {$exam['name']}");
        $header = ['Employee ID', 'Name', 'Email', 'Category'];
        for ($i = 1; $i <= $exam['series_count']; $i++) {
            $header[] = "Series $i" . ($exam['limits'] ? " ({$exam['limits'][$i - 1]})" : '');
        }
        array_push($header, 'Total (' . fmt_marks($exam['total_marks']) . ')', 'Entered by', 'Entered on');
        $rows = array_map(static fn ($r) => [
            $r['employee_code'], $r['name'], $r['email'], category_label($r['category']),
            ...($r['marks'] ?: array_fill(0, (int) $exam['series_count'], '')),
            fmt_marks($r['total']), (string) $r['entered_by'], fmt_time($r['entered_at']),
        ], ExamSheet::all($id));
        Csv::send("exam-$id-scores", $header, $rows);
    }
}
