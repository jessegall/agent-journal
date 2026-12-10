<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Deprecated\Records\Contracts\RecordRegistry;
use App\Deprecated\Records\Contracts\RecordSummaryRegistry as RecordSummaryRegistryContract;
use Domain\Chat\Contracts\Docking\FallbackDockFinder as FallbackDockFinderContract;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Exceptions\DockDefinitionInvalid;

/**
 * Every record whose owner summarizes it docks as that summary, and every other record type with its link card.
 *
 * @deprecated
 */
final readonly class FallbackDockFinder implements FallbackDockFinderContract
{
    public function __construct(private RecordRegistry $records, private RecordSummaryRegistryContract $summaries) {}

    public function covers(string $type): bool
    {
        return $this->summaries->covers($type) || in_array($type, $this->records->types(), true);
    }

    public function definition(string $type): DockDefinition
    {
        if ($this->summaries->covers($type)) {
            return new DockDefinition($type, SummaryDockable::class, SummaryDockableProvider::class);
        }

        if (! $this->covers($type)) {
            throw DockDefinitionInvalid::unknown($type);
        }

        return new DockDefinition($type, LinkCardDockable::class, LinkCardDockableProvider::class);
    }
}
