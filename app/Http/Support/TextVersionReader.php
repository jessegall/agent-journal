<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\Contracts\TextRevision;
use App\Engine\Domains\Contracts\WrittenText;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\EditorVersionData;
use Illuminate\Support\Collection;

/**
 * Reads the versions of a written text as its history lists them.
 */
final readonly class TextVersionReader
{
    public function __construct(private ActorNameReader $names) {}

    /**
     * The versions of the text, the newest first, each read at its page under the name of the text's routes.
     *
     * @param  WrittenText  $text
     * @param  string  $routeName
     * @param  array<string, string>  $routeValues
     * @param  Option<int>  $shownNumber  the version that is read now; none for the newest
     * @return list<EditorVersionData>
     */
    public function versionsOf(
        WrittenText $text,
        string $routeName,
        array $routeValues,
        Option $shownNumber = new None(),
    ): array {
        $revisions = $text->newestRevisions();
        $newest = (int) $revisions->max('number');
        $names = $this->namesOf($text, $revisions);
        $versions = [];

        foreach ($revisions as $revision) {
            $href = self::addressOf($revision, $newest, $routeName, $routeValues);

            $versions[] = self::versionOf($revision, $names, $href, $newest, $shownNumber);
        }

        return $versions;
    }

    /**
     * The name of who wrote each revision, by the id of the actor: the journal for a text that comes with it.
     *
     * @param  WrittenText  $text
     * @param  Collection<int, covariant TextRevision>  $revisions
     * @return array<string, string>
     */
    private function namesOf(WrittenText $text, Collection $revisions): array
    {
        if ($text->isShipped()) {
            return array_fill_keys($revisions->pluck('actor_id')->all(), __('core.editor.journal'));
        }

        return $this->names->namesOfOwnersOrGone($revisions);
    }

    /**
     * One version at its address, with whether it is the one that is read now.
     *
     * @param  TextRevision  $revision
     * @param  array<string, string>  $names
     * @param  string  $href
     * @param  int  $newest
     * @param  Option<int>  $shownNumber
     * @return EditorVersionData
     */
    private static function versionOf(
        TextRevision $revision,
        array $names,
        string $href,
        int $newest,
        Option $shownNumber = new None(),
    ): EditorVersionData {
        $isShown = $revision->number === $shownNumber->getOrElse($newest);

        return EditorVersionData::ofRevision($revision, $names, $href, $newest, $isShown);
    }

    /**
     * Where the version is read: the newest one on the page of the history itself.
     *
     * @param  TextRevision  $revision
     * @param  int  $newest
     * @param  string  $routeName
     * @param  array<string, string>  $routeValues
     * @return string
     */
    private static function addressOf(
        TextRevision $revision,
        int $newest,
        string $routeName,
        array $routeValues,
    ): string {
        if ($revision->number === $newest) {
            return route("{$routeName}.history", $routeValues);
        }

        return route("{$routeName}.revision", [
            ...$routeValues,
            'revision' => $revision->number,
        ]);
    }
}
