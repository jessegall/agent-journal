<?php

declare(strict_types=1);

namespace Domain\Metrics\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a metric's page says of it above its numbers.
 */
#[TypeScript]
final class MetricData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $name
     * @param  string  $line  its project, unit and owner
     * @param  Option<string>  $chart  what stands in its chart block; none while it has no number
     * @param  PageActionData  $delete
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $line,
        public readonly Option $chart,
        public readonly PageActionData $delete,
    ) {}
}
