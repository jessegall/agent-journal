<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Something that happened in a project, and when.
 */
#[TypeScript]
final class ProjectMomentData extends JournalData
{
    public function __construct(
        public readonly CarbonImmutable $time,
        public readonly string $text,
    ) {}

    /**
     * The moment at the time, in words.
     */
    public static function at(CarbonInterface $time, string $text): self
    {
        return new self($time->toImmutable(), $text);
    }
}
