<?php
declare(strict_types=1);

namespace App\Controllers;

use App\ExamSheet;
use App\HttpError;
use App\View;

/** Officials enter the scores of the written exams. The admin uses the same page to correct them. */
final class Official
{
    public static function exams(): void
    {
        View::show('official/exams', ['title' => 'Written exams', 'nav' => 'exams', 'exams' => ExamSheet::exams()]);
    }

    /**
     * @param array<int, string>   $errors
     * @param array<int, string[]> $sent
     */
    private static function page(int $id, string $path, string $back, array $errors = [], array $sent = []): void
    {
        $data = ExamSheet::view($id);
        if ($errors) {
            http_response_code(422);
        }
        View::show('exam-sheet', ['title' => $data['exam']['name'], 'nav' => 'exams', 'editable' => true, 'path' => $path, 'back' => $back, 'errors' => $errors, 'sent' => $sent] + $data);
    }

    public static function sheet(int $id): void
    {
        self::page($id, "/exams/$id", '/exams');
    }

    public static function save(int $id): void
    {
        self::saveSheet($id, "/exams/$id", '/exams');
    }

    public static function adminSheet(int $id): void
    {
        self::page($id, "/admin/exams/$id/scores", "/admin/exams/$id");
    }

    public static function adminSave(int $id): void
    {
        self::saveSheet($id, "/admin/exams/$id/scores", "/admin/exams/$id");
    }

    private static function saveSheet(int $id, string $path, string $back): void
    {
        $exam = ExamSheet::exam($id);
        $marks = is_array($_POST['marks'] ?? null) ? $_POST['marks'] : [];
        $before = is_array($_POST['before'] ?? null) ? $_POST['before'] : [];
        $sent = [];
        foreach ($marks as $employee => $list) {
            if (!is_int($employee) || !is_array($list)) {
                throw new HttpError(400, 'Some of the details sent were not valid.');
            }
            if (count($list) !== (int) $exam['series_count']) {
                throw new HttpError(422, 'The administrator has changed this exam. Go back, reload the page and enter the marks again.');
            }
            for ($i = 1; $i <= $exam['series_count']; $i++) {
                $m = $list[$i] ?? '';
                if (!is_string($m) || !mb_check_encoding($m, 'UTF-8')) {
                    throw new HttpError(400, 'Some of the details sent were not valid.');
                }
                $sent[$employee][] = trim(mb_substr($m, 0, 20));
            }
        }
        [$saved, $errors] = ExamSheet::save($id, $sent, array_filter($before, is_string(...)));
        if ($errors) {
            self::page($id, $path, $back, $errors, $sent);
            return;
        }
        flash($saved ? 'success' : 'info', $saved ? "Scores saved for $saved " . ($saved === 1 ? 'employee.' : 'employees.') : 'There was nothing new to save.');
        redirect($path, ExamSheet::filters() + ['page' => query('page')]);
    }
}
