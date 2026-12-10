<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Exceptions;

use LogicException;

/**
 * A resource's related resource was resolved although the model did not load the relation or has no related record.
 *
 * @deprecated
 */
final class RelatedResourceMissing extends LogicException
{
    public static function create(): self
    {
        return new self('The related resource is missing: load the relation with #[Load] before the resource is made.');
    }
}
