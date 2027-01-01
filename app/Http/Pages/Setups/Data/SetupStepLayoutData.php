<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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
     * @param  string  $title
     * @param  Option<string>  $line
     * @param  SetupActionData|Optional  $back
     * @param  SetupActionData|Optional  $primary
     * @param  list<SetupOptionData>  $options
     * @param  bool  $isCentred
     * @param  bool  $isWide
     * @param  bool  $isFinished
     */
    public function __construct(
        public readonly string $title,
        public readonly Option $line,
        public readonly SetupActionData|Optional $back,
        public readonly SetupActionData|Optional $primary,
        #[DataCollectionOf(SetupOptionData::class)]
        public readonly array $options,
        public readonly bool $isCentred,
        public readonly bool $isWide,
        public readonly bool $isFinished,
    ) {}

    /**
     * A step with its heading and line, its way back and its way on, its cards, and how it stands.
     *
     * @param  string  $title
     * @param  Option<string>  $line
     * @param  SetupActionData|Optional  $back
     * @param  SetupActionData|Optional  $primary
     * @param  list<SetupOptionData>  $options
     * @param  bool  $isCentred
     * @param  bool  $isWide
     * @param  bool  $isFinished
     * @return self
     */
    public static function ofStep(
        string $title,
        Option $line,
        SetupActionData|Optional $back,
        SetupActionData|Optional $primary,
        array $options,
        bool $isCentred,
        bool $isWide,
        bool $isFinished,
    ): self {
        return new self(
            $title,
            $line,
            $back,
            $primary,
            $options,
            $isCentred,
            $isWide,
            $isFinished,
        );
    }

    /**
     * A step with its heading and line alone: no cards and no buttons.
     */
    public static function ofHeading(string $title, string $line, bool $isCentred): self
    {
        return new self(
            $title,
            new Some($line),
            Optional::create(),
            Optional::create(),
            [],
            $isCentred,
            false,
            false,
        );
    }
}
