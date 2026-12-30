<?php

declare(strict_types=1);

namespace Domain\TestExtension\Support;

use App\Engine\Options\Some;
use Domain\Chat\Contracts\ChatApi;
use Domain\Chat\Data\StartedChatData;
use Domain\Projects\Contracts\ProjectCheckoutContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Enums\WorkspaceMode;
use Domain\Projects\ProjectCheckoutFilters;

/**
 * Starts a chat on its own branch and gives access to its checkout.
 */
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
     * Ends the checkout with its work kept until cleanup can safely clear it.
     */
    public function end(ProjectCheckoutContract $checkout): ProjectCheckoutContract
    {
        return $this->projects->endCheckout($checkout->projectId, $checkout->id);
    }
}
