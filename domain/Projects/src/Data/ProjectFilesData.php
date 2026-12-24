<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Closure;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The files of a project on its page: the places they are in, one under the other, the action that checks them, and the
 * earlier files and separate copies that are kept.
 */
#[TypeScript]
final class ProjectFilesData extends JournalData
{
    /**
     * @param  string  $title
     * @param  PageActionData  $action
     * @param  list<ProjectPlaceData>  $places
     * @param  list<ProjectRowData>  $rows
     */
    public function __construct(
        public readonly string $title,
        public readonly PageActionData $action,
        #[DataCollectionOf(ProjectPlaceData::class)]
        public readonly array $places,
        #[DataCollectionOf(ProjectRowData::class)]
        public readonly array $rows,
    ) {}

    /**
     * The files with only the actions that are offered, at their places and on what is kept.
     *
     * @param  Closure(PageActionData): bool  $isOffered
     * @return self
     */
    public function offering(Closure $isOffered): self
    {
        $places = array_map(
            static fn (ProjectPlaceData $place): ProjectPlaceData => $place->offering($isOffered),
            $this->places,
        );

        return clone ($this, [
            'places' => $places,
            'rows' => ProjectRowData::offeredOf($this->rows, $isOffered),
        ]);
    }

    /**
     * The files with the places instead of those they had.
     *
     * @param  list<ProjectPlaceData>  $places
     * @return self
     */
    public function withPlaces(array $places): self
    {
        return clone ($this, ['places' => $places]);
    }
}
