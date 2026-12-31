<?php

declare(strict_types=1);

namespace Domain\Metrics\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Which metric a page shows, and how it is deleted.
 */
#[TypeScript]
final class MetricData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $name
     * @param  PageActionData  $delete
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly PageActionData $delete,
    ) {}
}
