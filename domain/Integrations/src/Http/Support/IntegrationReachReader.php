<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderChoiceData;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Commands\ChooseIntegrationReach\ChooseIntegrationReachCommand;
use Domain\Integrations\Enums\IntegrationReach;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Reads in which chats an integration is used, and what its owner can make of that.
 */
final readonly class IntegrationReachReader
{
    public function __construct(private InboxesApi $inboxes, private CurrentActor $current) {}

    /**
     * Where the integration is used, by the name of its chat.
     */
    public function usedIn(IntegrationAccount $account): string
    {
        if ($account->inbox_id->isEmpty()) {
            return IntegrationReach::AllChats->label();
        }

        return $this->ownChatOf($account)
            ->map(static fn (InboxContract $chat): string => $chat->label)
            ->getOrElse(__('integrations.reach.no_chat'));
    }

    /**
     * Its own chat and every chat, for its owner; none when there is nothing to choose.
     *
     * @param  IntegrationAccount  $account
     * @return list<ReaderChoiceData>
     */
    public function choicesOf(IntegrationAccount $account): array
    {
        $ownChat = $this->ownChatOf($account);
        $isUsedInOne = $account->inbox_id->isDefined();

        if (! $account->isOwnedBy($this->current->actor()) || ($ownChat->isEmpty() && ! $isUsedInOne)) {
            return [];
        }

        $choices = [];

        foreach ($ownChat as $chat) {
            $choices[] = self::choice($account, $chat->label, IntegrationReach::OneChat, $isUsedInOne);
        }

        $every = IntegrationReach::AllChats;

        return [...$choices, self::choice($account, $every->label(), $every, ! $isUsedInOne)];
    }

    /**
     * The chat the integration belongs to; none when it is gone.
     *
     * @param  IntegrationAccount  $account
     * @return Option<InboxContract>
     */
    private function ownChatOf(IntegrationAccount $account): Option
    {
        return $account->ownInboxId()->flatMap(fn (string $inboxId): Option => $this->inboxes->findById($inboxId));
    }

    /**
     * One place to use the integration in.
     */
    private static function choice(
        IntegrationAccount $account,
        string $label,
        IntegrationReach $reach,
        bool $isCurrent,
    ): ReaderChoiceData {
        $values = ['reach' => $reach];
        $action = PageActionData::ofCommand($label, ChooseIntegrationReachCommand::class, $account->id, $values);

        return ReaderChoiceData::ofAction($action, $isCurrent);
    }
}
