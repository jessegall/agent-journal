<?php

declare(strict_types=1);

namespace Domain\Automation;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Automation\Models\AutomationRun;
use Override;

/**
 * Which runs of automations to read.
 *
 * @extends ResourceFilters<AutomationRun>
 */
final readonly class AutomationRunFilters extends ResourceFilters
{
    /**
     * The runs whose work ended up in the record, such as the inbox of a child agent the run started.
     *
     * @param  string  $receipt  the record as text
     * @return self
     */
    public static function withReceipt(string $receipt): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->withReceipt($receipt));
    }

    /**
     * The first run first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->oldest('id'));
    }
}
