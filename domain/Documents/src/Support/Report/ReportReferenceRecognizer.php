<?php

declare(strict_types=1);

namespace Domain\Documents\Support\Report;

use App\Records\Numbers\NumberedReferenceRecognizer;

/**
 * Recognizes a whole input that is a report reference, such as report 104, in any case.
 *
 * @deprecated
 */
final readonly class ReportReferenceRecognizer extends NumberedReferenceRecognizer
{
    protected function word(): string
    {
        return 'report';
    }
}
