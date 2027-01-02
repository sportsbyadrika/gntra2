<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Csv;
use App\ExamSheet;
use App\PerformanceReport;
use App\View;

final class Reports
{
    public static function index(): void
    {
        View::show('admin/reports', ['title' => 'Reports', 'nav' => 'reports']);
    }

    private static function filters(): array
    {
        return ['category' => query('category'), 'q' => query('q')];
    }

    public static function performance(): void
    {
        $f = self::filters();
        $report = PerformanceReport::build($f);
        $found = count($report['rows']);
        [$page, $pages] = ExamSheet::page($found, 50);
        View::show('admin/report-performance', [
            'title'     => 'Employees performance result',
            'nav'       => 'reports',
            'rows'      => array_slice($report['rows'], ($page - 1) * 50, 50),
            'exams'     => $report['exams'],
            'unmatched' => $report['unmatched'],
            'filters'   => $f,
            'found'     => $found,
            'page'      => $page,
            'pages'     => $pages,
        ]);
    }

    public static function performanceExport(): void
    {
        audit('exported', 'Employees performance result');
        $report = PerformanceReport::build(self::filters());
        $header = ['Name', 'Employee ID', 'Category', 'Team leader score', 'Number of entries', 'Team leaders', 'Note'];
        foreach ($report['exams'] as $x) {
            $header[] = "{$x['name']} (" . fmt_marks($x['total_marks']) . ')';
        }
        $rows = [];
        foreach ($report['rows'] as $r) {
            $rows[] = [
                $r['name'], $r['employee_code'], category_label($r['category']), fmt_score($r['average']), count($r['entries']),
                implode('; ', array_map(static fn ($p) => $p['lead_name'] . ' (' . fmt_score($p['total']) . ')', $r['entries'])),
                in_array(true, array_column($r['entries'], 'by_name'), true) ? 'Matched by name' : '',
                ...array_map(static fn ($x) => fmt_marks($r['exams'][$x['id']] ?? null), $report['exams']),
            ];
        }
        Csv::send('employees-performance-result', $header, $rows);
    }
}
