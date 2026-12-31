<?php

declare(strict_types=1);

namespace Domain\Metrics\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a number read before somebody corrected it.
 */
#[TypeScript]
final class MetricChangeData extends JournalData
{
    /**
     * @param  string  $was  the number it read, with its labels when those were different
     * @param  string  $by  who corrected it
     * @param  string  $changedAt  when
     */
    public function __construct(
        public readonly string $was,
        public readonly string $by,
        public readonly string $changedAt,
    ) {}
}
