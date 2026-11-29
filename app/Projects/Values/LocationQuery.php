<?php

declare(strict_types=1);

namespace App\Projects\Values;

use App\Projects\Contracts\ProjectDirectory;
use App\Projects\Data\ProjectLocationPageData;
use App\Support\ActorReference;
use Illuminate\Http\Request;
use JsonException;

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
    ) {}

    public static function fromRequest(Request $request, ActorReference $viewer): self
    {
        $search = trim($request->string('locationQuery')->limit(self::SEARCH_MAXIMUM, '')->toString());
        $cursor = $request->string('locationCursor')->toString();

        return new self($search, self::unwrap($cursor, $search, $viewer), $viewer);
    }

    /**
     * The page of locations the query asks for, its next cursor bound to this viewer and search.
     */
    public function pageIn(ProjectDirectory $directory): ProjectLocationPageData
    {
        $page = $directory->locations($this->search, $this->cursor);

        return new ProjectLocationPageData(
            $page->locations,
            $page->nextCursor === null ? null : $this->wrap($page->nextCursor),
        );
    }

    private function wrap(string $cursor): string
    {
        $json = json_encode(['s' => $this->search, 'v' => $this->viewer->text(), 'c' => $cursor], JSON_THROW_ON_ERROR);

        return rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
    }

    /**
     * The directory's cursor the wrapped one carries, when it was made for this search and viewer; none otherwise.
     */
    private static function unwrap(string $wrapped, string $search, ActorReference $viewer): string|null
    {
        if ($wrapped === '' || strlen($wrapped) > self::CURSOR_MAXIMUM) {
            return null;
        }

        try {
            $json = (string) base64_decode(strtr($wrapped, '-_', '+/'), true);
            $fields = json_decode($json, true, 3, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        $isBound = is_array($fields)
            && ($fields['s'] ?? null) === $search
            && ($fields['v'] ?? null) === $viewer->text();

        $cursor = is_array($fields) ? ($fields['c'] ?? null) : null;

        if ($isBound && is_string($cursor)) {
            return $cursor;
        }

        return null;
    }
}
