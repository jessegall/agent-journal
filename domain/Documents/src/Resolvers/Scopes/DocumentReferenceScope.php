<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers\Scopes;

use App\Support\Resolver\Scopes\ReferenceScope;
use Domain\Documents\Exceptions\DocumentMissing;
use Exception;

/**
 * Keeps the document that the text its source names refers to, by number or id; one no document has is refused as
 * DocumentMissing.
 */
final readonly class DocumentReferenceScope extends ReferenceScope
{
    protected function missingNumber(int $number): Exception
    {
        return DocumentMissing::numbered($number);
    }

    protected function missingId(string $id): Exception
    {
        return DocumentMissing::identified($id);
    }
}
