<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Utils\SharedAnswers;
use Closure;
use Domain\Projects\Dto\CheckoutSettings;
use Domain\Projects\Dto\CheckoutStart;
use Domain\Projects\Dto\GitFolder;

/**
 * Reads the newest commit of a repository the journal keeps. Agents that start together share one question to its remote.
 */
final readonly class NewestCommitReader
{
    /**
     * How long, in seconds, a commit counts as the newest for the agents that start after the one that asked.
     */
    private const int SHARED_SECONDS = 15;

    /**
     * How long, in seconds, a repository that was moved counts as the newest, which is longer than agents that were started
     * together take to get there.
     */
    private const int MOVED_SECONDS = 60;

    /**
     * How long, in seconds, one agent may ask or move before another does it too.
     */
    private const int ASKING_SECONDS = 120;

    public function __construct(private CheckoutGitRunner $git, private SharedAnswers $answers) {}

    /**
     * The newest commit of the branch the repository stands on at its remote, as the agent may read it.
     *
     * @param  GitFolder  $repository
     * @param  string  $storageId  where the journal keeps the repository
     * @param  string  $actorId
     * @param  Option<string>  $remote  none for a project without one
     * @return CheckoutStart
     */
    public function newestOf(
        GitFolder $repository,
        string $storageId,
        string $actorId,
        Option $remote = new None(),
    ): CheckoutStart {
        return $this->startUnder(
            "projects.newest-commit:{$storageId}",
            self::SHARED_SECONDS,
            fn (): CheckoutStart => $this->git->newestOf($repository, $actorId, $remote),
        );
    }

    /**
     * Moves the repository to its newest commit and gives where it stands then, with the Git settings its readers share when
     * those are given. Agents that start together share one move.
     *
     * @param  GitFolder  $repository
     * @param  string  $storageId  where the journal keeps the repository
     * @param  string  $actorId
     * @param  Option<string>  $remote  none for a project without one
     * @param  Option<CheckoutSettings>  $settings  none for an agent that writes, which has settings of its own
     * @return CheckoutStart
     */
    public function moveToNewest(
        GitFolder $repository,
        string $storageId,
        string $actorId,
        Option $remote = new None(),
        Option $settings = new None(),
    ): CheckoutStart {
        $use = $settings->isDefined() ? 'readers' : 'writers';

        return $this->startUnder(
            "projects.moved-to-newest:{$storageId}:{$use}",
            self::MOVED_SECONDS,
            fn (): CheckoutStart => $this->movedStart($repository, $actorId, $remote, $settings),
        );
    }

    /**
     * Where the repository stands after it moved to its newest commit and got the settings.
     *
     * @param  GitFolder  $repository
     * @param  string  $actorId
     * @param  Option<string>  $remote
     * @param  Option<CheckoutSettings>  $settings
     * @return CheckoutStart
     */
    private function movedStart(
        GitFolder $repository,
        string $actorId,
        Option $remote = new None(),
        Option $settings = new None(),
    ): CheckoutStart {
        $moved = $this->git->forward($repository, $actorId, $remote);
        $hasSettings = $settings->map($this->git->layOutSettings($repository, ?))->getOrElse(false);

        return $moved->withSettings($hasSettings);
    }

    /**
     * The start the agents that ask together share. One of a remote that was not read counts for nobody else, so the
     * next agent asks again.
     *
     * @param  string  $key
     * @param  int  $keptSeconds
     * @param  Closure(): CheckoutStart  $find
     * @return CheckoutStart
     */
    private function startUnder(string $key, int $keptSeconds, Closure $find): CheckoutStart
    {
        $values = $this->answers->remember(
            $key,
            $keptSeconds,
            self::ASKING_SECONDS,
            static fn (): array => self::valuesOf($find()),
            new Some(static fn (array $values): bool => ! $values['isRemoteUnread']),
        );

        return new CheckoutStart(
            Option::fromValue($values['commit']),
            Option::fromValue($values['branch']),
            $values['isRemoteUnread'],
            $values['hasSettings'],
        );
    }

    /**
     * The start as the cache keeps it.
     *
     * @param  CheckoutStart  $start
     * @return array{commit: string|null, branch: string|null, isRemoteUnread: bool, hasSettings: bool}
     */
    private static function valuesOf(CheckoutStart $start): array
    {
        return [
            'commit' => $start->commit->getOrElse(null),
            'branch' => $start->branch->getOrElse(null),
            'isRemoteUnread' => $start->isRemoteUnread,
            'hasSettings' => $start->hasSettings,
        ];
    }
}
