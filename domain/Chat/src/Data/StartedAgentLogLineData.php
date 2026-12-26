<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Chat\Dto\StartedAgentLogLine;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line a child agent wrote about its work, with the way to the record it is about.
 */
#[TypeScript]
final class StartedAgentLogLineData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $recordLabel
     * @param  Option<string>  $href  none for a record that does not open beside the chat
     * @param  string  $text
     * @param  bool  $isImportant
     * @param  CarbonImmutable  $writtenAt
     */
    public function __construct(
        public readonly string $key,
        public readonly string $recordLabel,
        public readonly Option $href,
        public readonly string $text,
        public readonly bool $isImportant,
        public readonly CarbonImmutable $writtenAt,
    ) {}

    /**
     * The line, whose record opens at the address.
     *
     * @param  StartedAgentLogLine  $line
     * @param  Option<string>  $href
     * @return self
     */
    public static function ofLine(StartedAgentLogLine $line, Option $href): self
    {
        return new self(
            $line->key,
            $line->recordLabel,
            $href,
            $line->text,
            $line->isImportant,
            $line->writtenAt,
        );
    }
}
