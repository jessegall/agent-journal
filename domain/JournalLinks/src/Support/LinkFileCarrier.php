<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use Closure;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\JournalLinks\Data\Contract\ChangeData;
use Domain\JournalLinks\Dto\LinkFile;
use Domain\JournalLinks\Enums\FileCarriage;
use Domain\JournalLinks\Models\JournalLink;
use Illuminate\Contracts\Cache\Repository;
use SensitiveParameter;

/**
 * Brings the files of messages over a link, for its guest: those from here before the host gets their message, and
 * those of the host before their message is written here. A file that fails time after time while the line works is
 * left behind, so it never holds up the messages; its name then stands in the text.
 */
final readonly class LinkFileCarrier
{
    /**
     * How often a file is tried.
     */
    private const int TRIES = 3;

    /**
     * After how many seconds no next file is started, so the messages behind it are not kept waiting.
     */
    private const int SECONDS = 10;

    public function __construct(
        private JournalLinkClient $client,
        private LinkFileStore $held,
        private InboxesApi $inboxes,
        private Repository $cache,
    ) {}

    /**
     * Gives the host the files of these changes from here.
     *
     * @param  JournalLink  $link
     * @param  string  $key
     * @param  list<ChangeData>  $changes
     * @return FileCarriage
     */
    public function send(JournalLink $link, #[SensitiveParameter] string $key, array $changes): FileCarriage
    {
        return $this->carry($link, $changes, $this->sendOne($link, $key, ?));
    }

    /**
     * Fetches the files of these changes from the host.
     *
     * @param  JournalLink  $link
     * @param  string  $key
     * @param  list<ChangeData>  $changes
     * @return FileCarriage
     */
    public function fetch(JournalLink $link, #[SensitiveParameter] string $key, array $changes): FileCarriage
    {
        return $this->carry($link, $changes, $this->fetchOne($link, $key, ?));
    }

    /**
     * Gives the host one file, and gives whether it took it.
     */
    private function sendOne(JournalLink $link, #[SensitiveParameter] string $key, LinkFile $file): bool
    {
        return $this->inboxes->findUploadById($file->id)
            ->filter($this->client->sendFile($link, $key, ?))
            ->isDefined();
    }

    /**
     * Fetches one file of the host, unless it is here already; gives whether it is here now.
     */
    private function fetchOne(JournalLink $link, #[SensitiveParameter] string $key, LinkFile $file): bool
    {
        if ($this->held->has($link->id, $file->id)) {
            return true;
        }

        if (! $this->held->isBelowDailyLimit($link->id, $file->size)) {
            return false;
        }

        $fetch = $this->client->fetchFile($link, $key, $file, ?);

        return $this->held->keep($link->id, $file->id, $fetch);
    }

    /**
     * Counts a try of each file of the changes that did not cross, once it is known that the line itself works.
     *
     * @param  JournalLink  $link
     * @param  list<ChangeData>  $changes
     */
    public function countTries(JournalLink $link, array $changes): void
    {
        foreach ($this->openFilesOf($link, $changes) as $file) {
            $this->note($link, $file, $this->triesOf($link, $file) + 1);
        }
    }

    /**
     * Brings each file of the changes that did not cross yet.
     *
     * @param  JournalLink  $link
     * @param  list<ChangeData>  $changes
     * @param  Closure(LinkFile): bool  $bring
     * @return FileCarriage
     */
    private function carry(JournalLink $link, array $changes, Closure $bring): FileCarriage
    {
        $startedAt = hrtime(true);
        $outcome = FileCarriage::Done;

        foreach ($this->openFilesOf($link, $changes) as $file) {
            if (hrtime(true) - $startedAt > self::SECONDS * 1_000_000_000) {
                return FileCarriage::Paused;
            }

            if ($bring($file)) {
                $this->note($link, $file, self::TRIES);
            } else {
                $outcome = FileCarriage::Failed;
            }
        }

        return $outcome;
    }

    /**
     * The files of the changes that neither crossed nor were given up.
     *
     * @param  JournalLink  $link
     * @param  list<ChangeData>  $changes
     * @return list<LinkFile>
     */
    private function openFilesOf(JournalLink $link, array $changes): array
    {
        $files = array_merge(...array_map(LinkFile::listOf(...), $changes));

        $open = array_filter($files, fn (LinkFile $file): bool => $this->triesOf($link, $file) < self::TRIES);

        return array_values($open);
    }

    /**
     * How often the file was tried; the most for one that crossed.
     */
    private function triesOf(JournalLink $link, LinkFile $file): int
    {
        return $this->cache->integer(self::noteOf($link, $file), 0);
    }

    /**
     * Notes how often the file was tried, for as long as its message can be requested again.
     */
    private function note(JournalLink $link, LinkFile $file, int $tries): void
    {
        $this->cache->put(self::noteOf($link, $file), $tries, now()->addDay());
    }

    /**
     * Where that is noted.
     */
    private static function noteOf(JournalLink $link, LinkFile $file): string
    {
        return "journal-link:{$link->id}:file:{$file->id}";
    }
}
