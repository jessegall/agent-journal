<?php

declare(strict_types=1);

namespace Tests\Fixtures\Web\Types;

use App\Web\Contracts\PropertyResolver;
use App\Web\Creation\SurfaceContext;

/** @implements PropertyResolver<string> */
final class VisitLabelResolver implements PropertyResolver
{
    public const string LABEL = 'From the visit';

    public function resolve(SurfaceContext $context): string
    {
        return self::LABEL;
    }
}
