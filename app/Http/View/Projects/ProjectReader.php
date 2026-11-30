<?php

declare(strict_types=1);

namespace App\Http\View\Projects;

use App\Projects\Data\ProjectData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The chosen project read beside the list: the agents in it, the agents that could be assigned, and the places they can
 * be assigned to work in; only the first page of places is offered.
 */
#[TypeScript]
final class ProjectReader extends Data
{
    /**
     * @param  list<PlaceChoice>  $places
     */
    public function __construct(
        public readonly ProjectData $project,
        public readonly ProjectAgentList $assigned,
        public readonly ProjectAgentList $others,
        #[DataCollectionOf(PlaceChoice::class)]
        public readonly array $places,
        public readonly bool $hasMorePlaces,
    ) {}
}
