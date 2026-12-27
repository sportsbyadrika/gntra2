<?php
declare(strict_types=1);

namespace App;

final class Scoring
{
    public const QUESTIONS = 20;
    public const COMMON = 12;

    public const POINTS = [5 => 'Outstanding', 4 => 'Very good', 3 => 'Good', 2 => 'Needs improvement', 1 => 'Unsatisfactory'];

    /** Labels shown inside the answer buttons: English, Malayalam. */
    public const BUTTONS = [
        '1'  => ['Unsatisfactory', 'തൃപ്തികരമല്ല'],
        '2'  => ['Needs improvement', 'മെച്ചപ്പെടണം'],
        '3'  => ['Good', 'നല്ലത്'],
        '4'  => ['Very good', 'വളരെ നല്ലത്'],
        '5'  => ['Outstanding', 'ഏറ്റവും മികച്ചത്'],
        'NA' => ['Not applicable', 'ബാധകമല്ല'],
    ];

    public const RECOMMENDATIONS = [
        'empanelled' => ['Continue the engagement', 'Improvement plan with review in 3 months', 'Ask the agency for a replacement'],
        'on_role'    => ['Continue in the present role', 'Training needed', 'Improvement plan with review in 3 months'],
    ];

    public const REMARKS = [
        'evidence'     => ['Evidence for scores of 1, 2 or 5', 'For example a Jira ticket, a release, a defect count or a dated incident.'],
        'achievements' => ['Main achievements', ''],
        'strengths'    => ['Strengths', ''],
        'improvements' => ['Areas to improve', ''],
        'training'     => ['Training needed', ''],
        'goals'        => ['Goals for next year', ''],
    ];

    /**
     * @param array<int, int|string> $answers question number => 1..5 or 'NA'
     * @return array{answered:int, common:int, role:int, scored:int, total:?float, grade:?string}
     */
    public static function calculate(array $answers): array
    {
        $common = $role = $scored = 0;
        foreach ($answers as $number => $value) {
            if ($value === 'NA') {
                continue;
            }
            $scored++;
            if ($number <= self::COMMON) {
                $common += (int) $value;
            } else {
                $role += (int) $value;
            }
        }
        $total = count($answers) === self::QUESTIONS && $scored > 0
            ? round(($common + $role) / (5 * $scored) * 100, 1)
            : null;
        return [
            'answered' => count($answers),
            'common'   => $common,
            'role'     => $role,
            'scored'   => $scored,
            'total'    => $total,
            'grade'    => $total === null ? null : self::grade($total),
        ];
    }

    public static function grade(float $total): string
    {
        return match (true) {
            $total >= 90 => 'A+ Outstanding',
            $total >= 75 => 'A Very good',
            $total >= 60 => 'B Good',
            $total >= 45 => 'C Needs improvement',
            default      => 'D Unsatisfactory',
        };
    }

    /**
     * What still has to be completed before submission.
     * @return string[]
     */
    public static function missing(array $answers, ?string $evidence, ?string $recommendation, string $category): array
    {
        $missing = [];
        $left = self::QUESTIONS - count($answers);
        if ($left > 0) {
            $missing[] = $left === 1 ? '1 question' : "$left questions";
        } elseif (self::calculate($answers)['scored'] === 0) {
            $missing[] = 'at least one score (all are NA)';
        }
        if (array_intersect($answers, [1, 2, 5]) && trim((string) $evidence) === '') {
            $missing[] = 'evidence';
        }
        if (!in_array($recommendation, self::RECOMMENDATIONS[$category], true)) {
            $missing[] = 'recommendation';
        }
        return $missing;
    }
}
