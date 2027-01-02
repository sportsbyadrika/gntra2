<?php
declare(strict_types=1);

namespace App;

/** The printable page of a submitted assessment. */
final class Report
{
    public static function show(array $person, bool $withReview): void
    {
        if ($person['status'] !== 'submitted') {
            throw new HttpError(422, 'The report is available only after the assessment is submitted.');
        }
        $answers = People::answers([$person['assessment_id']])[$person['assessment_id']];
        audit('report_opened', 'Personnel ID ' . $person['id']);
        echo View::part('report', [
            'person'     => $person,
            'questions'  => People::questions($person),
            'answers'    => $answers,
            'result'     => Scoring::calculate($answers),
            'corrected'  => Assessments::correctedAt($person),
            'withReview' => $withReview && $person['reviewed_at'] !== null,
        ]);
    }
}
