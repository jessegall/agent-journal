<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Support\ActorNameRegistry;
use Domain\Tasks\Dtos\TaskDependencyLink;
use Domain\Tasks\Dtos\TaskDependencyRelationship;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task's direct waits as its reader shows them: the tasks it waits for and the tasks it holds up.
 *
 * @deprecated
 */
#[TypeScript]
final class TaskDependenciesData extends Data
{
    /**
     * @param  list<TaskDependencyItemData>  $waitsFor
     * @param  list<TaskDependencyItemData>  $holdsUp
     */
    public function __construct(
        #[DataCollectionOf(TaskDependencyItemData::class)]
        public readonly array $waitsFor,
        #[DataCollectionOf(TaskDependencyItemData::class)]
        public readonly array $holdsUp,
    ) {}

    public static function ofWaits(TaskDependencyRelationship $waits, ActorNameRegistry $names): self
    {
        $waitsFor = array_map(fn (TaskDependencyLink $link) => TaskDependencyItemData::ofLink($link, $names), $waits->waitsFor);
        $holdsUp = array_map(fn (TaskDependencyLink $link) => TaskDependencyItemData::ofLink($link, $names), $waits->holdsUp);

        return new self(
            $waitsFor,
            $holdsUp,
        );
    }
}
