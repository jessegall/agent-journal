<?php

declare(strict_types=1);

namespace Domain\Automation;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Records\RecordReference;
use Domain\Automation\Models\Automation;
use Override;

/**
 * Which automations to read.
 *
 * @extends ResourceFilters<Automation>
 */
final readonly class AutomationFilters extends ResourceFilters
{
    /**
     * The newest first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->latest('number'));
    }

    /**
     * Keeps the automations that stand in the record.
     */
    public function in(RecordReference $place): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->in($place));
    }
}
