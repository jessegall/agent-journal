<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Setups\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Http\Pages\Setups\Data\SetupActionData;
use App\Deprecated\Http\Pages\Setups\Data\SetupOptionData;

/**
 * How a setup step's frame draws: its title and line, its way back and its way on, the cards it offers, and whether it is
 * centred or wide.
 *
 * @deprecated
 */
#[TypeScript]
final class SetupStepLayoutData extends Data
{
    /**
     * @param  list<SetupOptionData>  $options
     */
    public function __construct(
        public readonly string $title,
        public readonly string $line,
        public readonly SetupActionData|Optional $back,
        public readonly SetupActionData|Optional $primary,
        #[DataCollectionOf(SetupOptionData::class)]
        public readonly array $options,
        public readonly bool $isCentred,
        public readonly bool $isWide,
    ) {}
}
