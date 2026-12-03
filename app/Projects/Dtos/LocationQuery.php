<?php

declare(strict_types=1);

namespace App\Projects\Dtos;

use App\Actors\ActorReference;
use App\Projects\Contracts\ProjectDirectory;
use App\Projects\Data\LocationCursorData;
use App\Projects\Data\ProjectLocationPageData;
use Illuminate\Http\Request;
use Spatie\LaravelData\Dto;

/**
 * What a reload of the start locations asks: a search over project, environment and machine, and where the page
 * starts, as a cursor bound to its viewer and its search; a cursor made for another viewer or search starts at the
 * first page. Both are bounded before any read.
 */
final class LocationQuery extends Dto
{
    /**
     * The longest search a request may carry.
     */
    public const int SEARCH_MAXIMUM = 100;

    /**
     * The longest cursor a request may carry.
     */
    public const int CURSOR_MAXIMUM = 600;

    private function __construct(
        public readonly string $search,
        public readonly string|null $cursor,
        private readonly ActorReference $viewer,
        private readonly bool $isAcrossProjects,
    ) {}

    public static function fromRequest(Request $request, ActorReference $viewer): self
    {
        $search = trim($request->string('locationQuery')->limit(self::SEARCH_MAXIMUM, '')->toString());
        $cursor = $request->string('locationCursor')->toString();

        $isAcrossProjects = $request->boolean('locationEveryProject');

        $boundCursor = self::unwrap($cursor, $search, $viewer, $isAcrossProjects);

        return new self($search, $boundCursor, $viewer, $isAcrossProjects);
    }

    /**
     * The page of locations the query asks for, its next cursor bound to this viewer and search.
     */
    public function pageIn(ProjectDirectory $directory): ProjectLocationPageData
    {
        $page = $this->page($directory);

        return ProjectLocationPageData::from([
            'locations' => $page->locations,
            'nextCursor' => $this->nextCursor($page),
            'scratchFolderDescription' => $page->scratchFolderDescription,
        ]);
    }

    private function wrap(string $cursor): string
    {
        return LocationCursorData::from([
            's' => $this->search,
            'v' => $this->viewer->text(),
            'c' => $cursor,
            'a' => $this->isAcrossProjects,
        ])->encode();
    }

    /**
     * The directory's cursor the wrapped one carries, when it was made for this search and viewer; none otherwise.
     */
    private static function unwrap(
        string $wrapped,
        string $search,
        ActorReference $viewer,
        bool $isAcrossProjects,
    ): string|null {
        if ($wrapped === '' || strlen($wrapped) > self::CURSOR_MAXIMUM) {
            return null;
        }

        $cursor = LocationCursorData::decode($wrapped);

        if ($cursor?->isBoundTo($search, $viewer->text(), $isAcrossProjects)) {
            return $cursor->cursor;
        }

        return null;
    }

    private function nextCursor(ProjectLocationPageData $page): string|null
    {
        if ($page->nextCursor === null) {
            return null;
        }

        return $this->wrap($page->nextCursor);
    }

    private function page(ProjectDirectory $directory): ProjectLocationPageData
    {
        if ($this->isAcrossProjects) {
            return $directory->ownerLocations($this->search, $this->cursor);
        }

        return $directory->locations($this->search, $this->cursor);
    }
}
