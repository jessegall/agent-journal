<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Chat\Contracts\NewAgentSetup;
use Domain\Plugins\Contracts\ReviewChatStarter;
use Domain\Plugins\Data\ReviewChatData;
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
    ): ReviewChatData {
        $chat = $this->chats->createChat(
            $consent->accountId,
            $label,
            $consent->model,
            $consent->effort,
            subject: new Some(RecordReference::to(PluginCheckRun::class, $runId)),
            setup: new Some($this),
            message: new Some($message),
        );

        return ReviewChatData::from([
            'agentActorId' => $chat->agentActorId,
            'inboxId' => $chat->inbox->id,
        ]);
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
    public function setUp(string $agentActorId, AccountProvider $driver, string $model, string $effort): void
    {
        $profile = new ReviewerProfile();

        $this->profiles->addHiddenAgent($agentActorId, $profile, $driver, $model, $effort);
    }
}
