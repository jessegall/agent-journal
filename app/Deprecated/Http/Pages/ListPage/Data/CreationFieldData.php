<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ListPage\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Http\Pages\ListPage\Data\CreationOptionData;

/**
 * One field of a creation form: the name it is sent under, its label, whether it takes several lines, and the options
 * to choose from when it is a choice.
 *
 * @deprecated
 */
#[TypeScript]
final class CreationFieldData extends Data
{
    /**
     * @param  list<CreationOptionData>  $options
     */
    public function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly bool $isMultiline = false,
        #[DataCollectionOf(CreationOptionData::class)]
        public readonly array $options = [],
    ) {}

    public static function line(string $name, string $label): self
    {
        return new self($name, $label);
    }

    public static function text(string $name, string $label): self
    {
        return new self($name, $label, isMultiline: true);
    }

    /**
     * @param  list<CreationOptionData>  $options
     */
    public static function choice(string $name, string $label, array $options): self
    {
        return new self($name, $label, options: $options);
    }
}
