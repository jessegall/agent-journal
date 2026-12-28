<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a followed process did since the last round, as a broadcast brings it to an open page.
 */
#[TypeScript]
final class ShownProcessData extends JournalData
{
    /**
     * @param  string  $processId
     * @param  bool  $isOver
     * @param  Option<ProcessProgressData>  $progress  none for a process that does not print how far it is
     * @param  Option<ProcessMemoryData>  $memory  none when nobody knows
     * @param  Option<ProcessAdditionData>  $addition  what it printed since; none for a page that does not show it
     */
    public function __construct(
        public readonly string $processId,
        public readonly bool $isOver,
        public readonly Option $progress,
        public readonly Option $memory,
        public readonly Option $addition = new None(),
    ) {}

    /**
     * The same with what the process printed since.
     *
     * @param  Option<ProcessAdditionData>  $addition
     * @return self
     */
    public function withAddition(Option $addition): self
    {
        return new self($this->processId, $this->isOver, $this->progress, $this->memory, $addition);
    }
}
