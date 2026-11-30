<?php

declare(strict_types=1);

namespace App\Projects\Values;

use App\Projects\Contracts\ProjectDirectory;
use App\Projects\Data\LocationCursorData;
use App\Projects\Data\ProjectLocationPageData;
use App\Support\ActorReference;
use Illuminate\Http\Request;
use JsonException;
use Spatie\LaravelData\Exceptions\CannotCreateData;
use TypeError;

/**
 * What a reload of the start locations asks: a search over project, environment and machine, and where the page
 * starts, as a cursor bound to its viewer and its search; a cursor made for another viewer or search starts at the
 * first page. Both are bounded before any read.
 */
final readonly class LocationQuery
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
        public string $search,
        public string|null $cursor,
        private ActorReference $viewer,
        private bool $isAcrossProjects,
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
        $page = $this->isAcrossProjects
            ? $directory->ownerLocations($this->search, $this->cursor)
            : $directory->locations($this->search, $this->cursor);

        return ProjectLocationPageData::from([
            'locations' => $page->locations,
            'nextCursor' => $page->nextCursor === null ? null : $this->wrap($page->nextCursor),
            'scratchFolderDescription' => $page->scratchFolderDescription,
        ]);
    }

    private function wrap(string $cursor): string
    {
        $json = LocationCursorData::from([
            's' => $this->search,
            'v' => $this->viewer->text(),
            'c' => $cursor,
            'a' => $this->isAcrossProjects,
        ])->toJson();

        return rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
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

        try {
            $cursor = LocationCursorData::from(
                json_decode((string) base64_decode(strtr($wrapped, '-_', '+/'), true), true, 3, JSON_THROW_ON_ERROR),
            );
        } catch (JsonException|CannotCreateData|TypeError) {
            return null;
        }

        if ($cursor->isBoundTo($search, $viewer->text(), $isAcrossProjects)) {
            return $cursor->cursor;
        }

        return null;
    }
}
