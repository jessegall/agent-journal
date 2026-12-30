<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Actors\ActorResolver;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Integrations\Commands\KeepProjectGithubAccount\KeepProjectGithubAccountCommand;
use Domain\Integrations\Commands\RefuseProjectGithubAccount\RefuseProjectGithubAccountCommand;
use Domain\Integrations\Enums\CheckRefusal;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Integrations\Support\RepositoryPreviewReader;
use Domain\Integrations\Support\UserAccess;
use Illuminate\Container\Container;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Checks at GitHub that the account reads the project's repository, and gives the project the account or the refusal.
 */
final class ChooseAccountForProject implements Job, ShouldQueue
{
    public int $tries = 1;

    public string $connection = 'long';

    public function __construct(
        public readonly string $accountId,
        public readonly string $projectId,
        public readonly string $actorId,
        public readonly string $choiceId,
    ) {}

    /**
     * Reads the repository with the account now; an account or project that is gone is left alone.
     */
    public function handle(
        ActorResolver $actors,
        UserAccess $access,
        RepositoryPreviewReader $previews,
        CommandBus $commands,
    ): void {
        foreach (IntegrationAccount::findById($this->accountId) as $account) {
            foreach (ProjectGithubAccount::query()->forProject($this->projectId)->option() as $chosen) {
                if (! $chosen->isChoosing($this->choiceId)) {
                    return;
                }

                try {
                    $permit = $access->permitToChoose($actors->actorOf($this->actorId), $account);
                    $preview = $previews->previewOf($permit, $chosen->repository);

                    $commands->dispatch(new KeepProjectGithubAccountCommand(
                        $account->id,
                        $this->projectId,
                        $preview->repository,
                        $this->choiceId,
                    ));
                } catch (DomainRefusal $refusal) {
                    $this->refuse(CheckRefusal::of($refusal), $commands);
                }
            }
        }
    }

    /**
     * Refuses the choice the queue gave up on.
     */
    public function failed(): void
    {
        $this->refuse(CheckRefusal::Unreachable, Container::getInstance()->make(CommandBus::class));
    }

    /**
     * Keeps why the project did not get the account.
     */
    private function refuse(CheckRefusal $reason, CommandBus $commands): void
    {
        $commands->dispatch(
            new RefuseProjectGithubAccountCommand($this->accountId, $this->projectId, $reason, $this->choiceId),
        );
    }
}
