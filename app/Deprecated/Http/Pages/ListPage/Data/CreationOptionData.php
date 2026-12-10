<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ListPage\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One choice of a creation form's field: the value it sends and the label it shows.
 *
 * @deprecated
 */
#[TypeScript]
final class CreationOptionData extends Data
{
    public function __construct(public readonly string $value, public readonly string $label) {}

    /**
     * A choice whose label is its own value, such as a plan type.
     */
    public static function named(string $value): self
    {
        return new self($value, $value);
    }
}
