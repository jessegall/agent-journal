<?php

declare(strict_types=1);

namespace Tests\Fixtures\NullableTypes;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use JsonSerializable;
use Override;

/**
 * A shelf that may have a colour, a label and a name.
 */
final class Shelf implements JsonSerializable
{
    /** @var string|null */
    public string|null $colour = null;

    /**
     * @param  Option<string>  $label
     */
    public function __construct(public readonly Option $label = new None()) {}

    /**
     * The name of the shelf with the number; null for none.
     */
    public function nameOf(?int $number): string|null
    {
        return $number === null ? null : "Shelf {$number}";
    }

    #[Override]
    public function jsonSerialize(): string|null
    {
        return $this->colour;
    }
}
