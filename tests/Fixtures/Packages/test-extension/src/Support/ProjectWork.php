<?php

declare(strict_types=1);

namespace Domain\TestExtension\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use Domain\Chat\Contracts\ChatApi;
use Domain\Chat\Data\StartedChatData;
use Domain\Projects\Contracts\ProjectCheckoutContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Enums\WorkspaceMode;
use Domain\Projects\ProjectCheckoutFilters;
use Domain\Projects\ProjectsDomain;

/**
 * Starts a chat on its own branch and gives access to its checkout.
 */
#[RequiresOptionalDomain(ProjectsDomain::class)]
final readonly class ProjectWork
{
    public function __construct(private ChatApi $chats, private ProjectsApi $projects) {}

    /**
     * Starts a chat in a separate copy of the project.
     */
    public function start(string $accountId, string $projectId, string $model, string $effort): StartedChatData
    {
        return $this->chats->createChat(
            $accountId,
            'Review changes',
            $model,
            $effort,
            project: new Some($projectId),
            workspace: new Some(WorkspaceMode::Worktree),
        );
    }

    /**
     * The checkout of the agent started for this project.
     */
    public function checkoutOf(StartedChatData $chat): ProjectCheckoutContract
    {
        $filters = ProjectCheckoutFilters::forActor($chat->agentActorId);

        return $this->projects->findCheckouts($filters)->sole();
    }

    /**
     * Asks to move a branch of the project a step forward, and gives the id the answer comes under.
     */
    public function release(string $projectId, string $branch, string $fromCommit, string $toCommit): string
    {
        return $this->projects->moveBranch($projectId, $branch, $fromCommit, $toCommit);
    }

    /**
     * Ends the checkout with its work kept until cleanup can safely clear it.
     */
    public function end(ProjectCheckoutContract $checkout): ProjectCheckoutContract
    {
        return $this->projects->endCheckout($checkout->projectId, $checkout->id);
    }
}
