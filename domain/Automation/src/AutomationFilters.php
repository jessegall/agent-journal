<?php

declare(strict_types=1);

namespace Domain\Automation;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Records\RecordReference;
use Domain\Automation\Models\Automation;

/**
 * Which automations to read.
 *
 * @extends ResourceFilters<Automation>
 */
final readonly class AutomationFilters extends ResourceFilters
{
    /**
     * Every automation, the newest first.
     */
    public static function all(): self
    {
        return new self()->inOrder(static fn (ModelQuery $query): ModelQuery => $query->latest('number'));
    }

    /**
     * Keeps the automations that stand in the record.
     */
    public function in(RecordReference $place): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->in($place));
    }
}
