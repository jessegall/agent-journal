<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Shell\Dto\ProcessMemory;
use App\Engine\Shell\Enums\MemorySource;
use App\Http\Support\SizeWords;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The memory of a process as a page writes it, and on hover where the number comes from.
 */
#[TypeScript]
final class ProcessMemoryData extends JournalData
{
    /**
     * @param  string  $words
     * @param  string  $source
     */
    public function __construct(public readonly string $words, public readonly string $source) {}

    /**
     * The words of the memory: the most the process held, with a plus when a part is missing, or what it needs.
     */
    public static function ofMemory(ProcessMemory $memory): self
    {
        $size = SizeWords::of($memory->bytes);

        $words = match ($memory->source) {
            MemorySource::Measured => $size,
            MemorySource::MeasuredInPart => __('core.process.memory.in_part', ['size' => $size]),
            MemorySource::EarlierRuns,
            MemorySource::Agent,
            MemorySource::Estimate => __('core.process.memory.needed', ['size' => $size]),
        };

        return new self($words, self::sourceOf($memory));
    }

    /**
     * The words of the memory a process waits for, as too little is free for it now.
     */
    public static function ofShortage(ProcessMemory $memory): self
    {
        $size = SizeWords::of($memory->bytes);

        return new self(__('core.process.memory.short', ['size' => $size]), self::sourceOf($memory));
    }

    /**
     * Where the number comes from.
     */
    private static function sourceOf(ProcessMemory $memory): string
    {
        return match ($memory->source) {
            MemorySource::Measured => __('core.process.memory.measured'),
            MemorySource::MeasuredInPart => __('core.process.memory.measured_in_part'),
            MemorySource::EarlierRuns => trans_choice('core.process.memory.earlier_runs', $memory->runCount),
            MemorySource::Agent => __('core.process.memory.by_agent'),
            MemorySource::Estimate => __('core.process.memory.estimate'),
        };
    }
}
