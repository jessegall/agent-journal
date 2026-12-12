<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How a setup step's frame draws: its title and line, its way back and its way on, the cards it offers, and whether it is
 * centred or wide.
 */
#[TypeScript]
final class SetupStepLayoutData extends JournalData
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

    /**
     * A step with its heading and line alone: no cards and no buttons.
     */
    public static function ofHeading(string $title, string $line, bool $isCentred): self
    {
        return new self(
            $title,
            $line,
            Optional::create(),
            Optional::create(),
            [],
            $isCentred,
            false,
        );
    }
}
