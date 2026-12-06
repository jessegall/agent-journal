<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Support\ActorNameRegistry;
use Domain\Tasks\Dtos\TaskWaitLink;
use Domain\Tasks\Dtos\TaskWaitRelationships;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task's direct waits as its reader shows them: the tasks it waits for and the tasks it holds up.
 */
#[TypeScript]
final class TaskWaitsData extends Data
{
    /**
     * @param  list<TaskWaitItemData>  $waitsFor
     * @param  list<TaskWaitItemData>  $holdsUp
     */
    public function __construct(
        #[DataCollectionOf(TaskWaitItemData::class)]
        public readonly array $waitsFor,
        #[DataCollectionOf(TaskWaitItemData::class)]
        public readonly array $holdsUp,
    ) {}

    public static function ofWaits(TaskWaitRelationships $waits, ActorNameRegistry $names): self
    {
        $waitsFor = array_map(fn (TaskWaitLink $link) => TaskWaitItemData::ofLink($link, $names), $waits->waitsFor);
        $holdsUp = array_map(fn (TaskWaitLink $link) => TaskWaitItemData::ofLink($link, $names), $waits->holdsUp);

        return new self(
            $waitsFor,
            $holdsUp,
        );
    }
}
