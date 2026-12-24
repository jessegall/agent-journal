<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A text of an integration that a change gives, with the one it takes the place of.
 */
#[TypeScript]
final class ReplacedTextData extends JournalData
{
    /**
     * @param  string  $text
     * @param  Option<string>  $previous  none when it stays the same
     */
    public function __construct(
        public readonly string $text,
        public readonly Option $previous,
    ) {}

    /**
     * The text beside the one there is now.
     */
    public static function between(string $previous, string $text): self
    {
        return self::from([
            'text' => $text,
            'previous' => Option::when($previous !== $text, $previous),
        ]);
    }
}
