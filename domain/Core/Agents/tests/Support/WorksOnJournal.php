<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Projects\Contracts\WorkingFolderReader;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;

/**
 * Has an agent work on the code of the journal, in a chat with somebody.
 */
trait WorksOnJournal
{
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * The repository of the journal, as the release names it.
     */
    private const string REPOSITORY = 'https://github.com/jessegall/agent-journal';

    /**
     * An agent whose turn runs in a chat with the other.
     */
    private function workerTalkingWith(Actor $other): Actor
    {
        $worker = $this->agentActor();

        $this->workInRun($worker, $this->openInbox('Talk', $other, $worker)->id);

        return $worker;
    }

    /**
     * Has only this actor work on the code of the journal.
     */
    private function letWorkOnJournal(Actor $developer): void
    {
        config(['journal.release.repository' => self::REPOSITORY]);

        $folders = $this->createStub(WorkingFolderReader::class);

        $folders->method('worksOnRepository')->willReturnCallback(
            static fn (Actor $actor, string $address): bool => $address === self::REPOSITORY
                && $actor->actorId() === $developer->actorId(),
        );

        $this->app->instance(WorkingFolderReader::class, $folders);
    }
}
