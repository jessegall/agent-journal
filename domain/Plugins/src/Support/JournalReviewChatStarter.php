<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Chat\Contracts\NewAgentSetup;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Data\FirstMessageData;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\AgentChoice;
use Domain\Plugins\Contracts\ReviewChatStarter;
use Domain\Plugins\Data\ReviewConsentData;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\ProfilesDomain;
use Override;

/**
 * Starts the review among the chats of the journal, with its agent on the hidden profile of a reviewer.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class JournalReviewChatStarter implements NewAgentSetup, ReviewChatStarter
{
    public function __construct(private ChatApi $chats, private ProfilesApi $profiles) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function start(
        string $runId,
        ReviewConsentData $consent,
        string $label,
        string $message,
    ): StartedConversationData {
        return $this->chats->createChat(
            $consent->accountId,
            CreateChatData::new($label, $consent->model, $consent->effort),
            new Some(RecordReference::to(PluginCheckRun::class, $runId)),
            new Some($this),
            new Some(FirstMessageData::new($message)),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addressOf(string $inboxId): string
    {
        return route('chats.show', $inboxId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function setUp(string $agentActorId, AgentChoice $choice): void
    {
        $profile = new ReviewerProfile();

        $this->profiles->addHiddenAgent($agentActorId, $profile, $choice->driver, $choice->model, $choice->effort);
    }
}
