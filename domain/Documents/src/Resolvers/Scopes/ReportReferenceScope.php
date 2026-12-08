<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers\Scopes;

use App\Support\Resolver\Scopes\ReferenceScope;
use Domain\Documents\Exceptions\ReportMissing;
use Exception;

/**
 * Keeps the report that the text its source names refers to, by number or id; one no report has is refused as
 * ReportMissing.
 */
final readonly class ReportReferenceScope extends ReferenceScope
{
    protected function missingNumber(int $number): Exception
    {
        return ReportMissing::numbered($number);
    }

    protected function missingId(string $id): Exception
    {
        return ReportMissing::identified($id);
    }
}
