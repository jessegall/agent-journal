<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Projects\PrivatePathRule;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\Contracts\WorkTextSource;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;

/**
 * Reads which paths outside its own folder a local child agent may read: the output its runs saved, and what its brief,
 * a later message to it or its work in another domain names. A message of someone from outside this journal
 * opens nothing.
 */
final readonly class OutsidePathReader
{
    /**
     * How many of the newest messages of the agent are looked at, next to its briefs.
     */
    private const int MESSAGES_READ = 50;

    /**
     * A path in the folder a run on the user's machine keeps its files in, by the id of the run.
     */
    private const string RUN_FILE = '~/\.journal/[^/]+/chats/(?<run>[0-9a-z]{26})/(?<folder>[^/]+)(?:/|$)~';

    /**
     * A path in the skills folder the journal gives a session on the user's machine, by the id of its first run.
     */
    private const string SKILL_FILE = '~/\.journal/[^/]+/session-folders/(?<run>[0-9a-z]{26})/skills(?<inside>/.*|)$~';

    /**
     * A full path in a text, or one from the home folder, without the number of a line or the end of a sentence after it;
     * the path of a web address is none.
     */
    private const string NAMED_PATH = '~(?<![\w./\~-])(?:\~|/[\w.@-]+)/[^\s`"\'<>(){}\[\],;|*?\\\\]+?'
        .'(?=(?::\d+(?:-\d+)?)?[.:!/]*(?:[\s`"\'<>(){}\[\],;|*?\\\\]|$))~u';

    public function __construct(
        private AccountProviderRegistry $providers,
        private DriverRunStore $runs,
        private InboxesApi $inboxes,
        private ActorResolver $actors,
        private PrivatePathRule $private,
        private Journal $journal,
        private ActorOriginReader $origins,
    ) {}

    /**
     * Whether the agent may read the path, though it lies outside the folder it works in.
     */
    public function isReadableBy(string $actorId, string $path, FolderReach $reach): bool
    {
        return $this->isOutputOf($actorId, $path)
            || $this->isOwnSkill($actorId, $path)
            || $this->isNamedTo($actorId, $path, $reach);
    }

    /**
     * Whether a run of the agent saved the path as its output.
     */
    public function isOutputOf(string $actorId, string $path): bool
    {
        if (preg_match(self::RUN_FILE, $path, $found) !== 1) {
            return false;
        }

        return in_array($found['folder'], $this->providers->openRunFolders(), true)
            && $this->runs->exists(DriverRunFilters::byActors($actorId)->only($found['run']));
    }

    /**
     * Whether the path lies in the skills the journal gave a session of the agent, and nothing below them is private.
     */
    private function isOwnSkill(string $actorId, string $path): bool
    {
        if (preg_match(self::SKILL_FILE, $path, $found) !== 1) {
            return false;
        }

        return ! $this->private->matches(ltrim($found['inside'], '/'))
            && $this->runs->exists(DriverRunFilters::byActors($actorId)->only($found['run']));
    }

    /**
     * Whether what others wrote to the agent names the path or a folder around it. A folder that holds the whole home folder
     * opens nothing.
     */
    private function isNamedTo(string $actorId, string $path, FolderReach $reach): bool
    {
        if ($this->private->matches($path)) {
            return false;
        }

        return array_any($this->foldersNamedTo($actorId, $reach), FolderReach::contains(?, $path));
    }

    /**
     * The full paths outside its folder that others named to the agent, each once. One that holds the whole home folder is
     * left out.
     *
     * @param  string  $actorId
     * @param  FolderReach  $reach
     * @return list<string>
     */
    public function foldersNamedTo(string $actorId, FolderReach $reach): array
    {
        return $this->foldersNamedIn($this->textsTo($actorId), $reach);
    }

    /**
     * The full paths outside the folder that the texts name, each once, without one that holds the whole home folder.
     *
     * @param  list<string>  $texts
     * @param  FolderReach  $reach
     * @return list<string>
     */
    public function foldersNamedIn(array $texts, FolderReach $reach): array
    {
        $folders = [];

        foreach ($texts as $text) {
            preg_match_all(self::NAMED_PATH, $text, $found);

            array_push($folders, ...array_map($reach->wholeOf(...), $found[0]));
        }

        $outside = array_filter(
            array_unique($folders),
            static fn (string $folder): bool => ! FolderReach::contains($folder, $reach->home())
                && ! FolderReach::contains($reach->folder, $folder),
        );

        return array_values($outside);
    }

    /**
     * What others wrote to the agent: its briefs, then its newest messages, then its work in every domain.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function textsTo(string $actorId): array
    {
        $briefIds = AgentAssignment::query()->forChildActor($actorId)->textsOf('message_id');

        $briefFilters = MessageFilters::all()->only($briefIds);

        $newestFilters = MessageFilters::all()
            ->forActor($this->actors->actorOf($actorId))
            ->last(self::MESSAGES_READ);

        $messages = $this->inboxes->findMessages($briefFilters)
            ->concat($this->inboxes->findMessages($newestFilters));

        $writerIds = $messages->pluck('actorId')->unique()->values()->all();
        $closedIds = [$actorId, ...array_keys($this->origins->originsOf($writerIds))];

        $texts = $messages
            ->reject(static fn (MessageContract $message): bool => in_array($message->actorId, $closedIds, true))
            ->map(static fn (MessageContract $message): string => $message->body)
            ->values()->all();

        return [...$texts, ...$this->workTextsFor($actorId)];
    }

    /**
     * What others wrote down for the agent to do, in every domain that keeps work.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function workTextsFor(string $actorId): array
    {
        $texts = [];

        foreach ($this->journal->extensions()->implementing(WorkTextSource::class)->make() as $source) {
            array_push($texts, ...$source->workTextsFor($actorId));
        }

        return $texts;
    }
}
