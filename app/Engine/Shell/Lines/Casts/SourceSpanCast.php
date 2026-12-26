<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Casts;

use App\Engine\Parsing\SourceSpan;
use Override;
use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;

/**
 * Reads a place in a shell line from its two offsets.
 */
final class SourceSpanCast implements Cast
{
    /**
     * @param  DataProperty  $property
     * @param  SourceSpan|array{start: int, end: int}  $value
     * @param  array<string, mixed>  $properties
     * @param  CreationContext<*>  $context
     * @return SourceSpan
     */
    #[Override]
    public function cast(
        DataProperty $property,
        mixed $value,
        array $properties,
        CreationContext $context,
    ): SourceSpan {
        if ($value instanceof SourceSpan) {
            return $value;
        }

        return new SourceSpan(...$value);
    }
}
