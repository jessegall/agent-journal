<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RunInboxArguments;

use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\SessionSettings;
use Domain\Core\Agents\InboxSubject;

/**
 * Opens driver runs with each kind of subject a test used to give them.
 */
final class RunOpener
{
    /**
     * The runs and settings, each about a subject.
     *
     * @return list<object>
     */
    public function opened(string $actorId, string $inboxId): array
    {
        return [
            new CreateDriverRunCommand($actorId, InboxSubject::of($inboxId), 'hash', 'driver', 'folder'),
            new CreateDriverRunCommand($actorId, 'inbox:chat', 'hash', 'driver', 'folder'),
            new CreateDriverRunCommand($actorId, 'inbox:'.$inboxId, 'hash', 'driver', 'folder'),
            new CreateDriverRunCommand(actorId: $actorId, subject: 'inbox:named', tokenHash: 'hash', driver: 'driver', workingFolder: 'folder'),
            new CreateDriverRunCommand($actorId, "inbox:{$inboxId}", 'hash', 'driver', 'folder'),
            new CreateDriverRunCommand($actorId, 'session', 'hash', 'driver', 'folder'),
            new SessionSettings('driver', 'account', 'model', 'effort', '/work', InboxSubject::of($inboxId)),
            $this->workInRun($actorId, 'inbox:'.$inboxId),
            $this->startRun('inbox:chat', 'token'),
        ];
    }

    /**
     * A run about the subject, opened with the token.
     */
    private function startRun(string $subject, string $token): object
    {
        return new CreateDriverRunCommand('actor', $subject, $token, 'driver', 'folder');
    }

    /**
     * A run of the actor about the subject.
     */
    private function workInRun(string $actorId, string $subject): object
    {
        return new CreateDriverRunCommand($actorId, $subject, 'hash', 'driver', 'folder');
    }
}
