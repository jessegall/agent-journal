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
use Domain\Integrations\Models\DescribedService;

/**
 * Reads in which chats an integration is used, and what its owner can make of that.
 */
final readonly class IntegrationReachReader
{
    public function __construct(private InboxesApi $inboxes, private CurrentActor $current) {}

    /**
     * Where the integration is used, by the name of its chat.
     */
    public function usedIn(DescribedService $service): string
    {
        if (! $service->account->isOffInNewChats()) {
            return IntegrationReach::AllChats->label();
        }

        return $this->chatOf($service)
            ->map(static fn (InboxContract $chat): string => $chat->label)
            ->getOrElse(__('integrations.reach.no_chat'));
    }

    /**
     * Its own chat and every chat, for its owner; none when there is nothing to choose.
     *
     * @param  DescribedService  $service
     * @return list<ReaderChoiceData>
     */
    public function choicesOf(DescribedService $service): array
    {
        $chats = $this->chatOf($service);
        $isUsedInOne = $service->account->isOffInNewChats();

        $hasChoice = $chats->isDefined() || $isUsedInOne;

        if (! $hasChoice || ! $service->account->isOwnedBy($this->current->actor())) {
            return [];
        }

        $choices = [];

        foreach ($chats as $chat) {
            $choices[] = self::choice($service, $chat->label, IntegrationReach::OneChat, $isUsedInOne);
        }

        $every = IntegrationReach::AllChats;

        return [...$choices, self::choice($service, $every->label(), $every, ! $isUsedInOne)];
    }

    /**
     * The chat the integration belongs to; none when it is gone.
     *
     * @param  DescribedService  $service
     * @return Option<InboxContract>
     */
    private function chatOf(DescribedService $service): Option
    {
        return $service->firstInboxId()->flatMap($this->inboxes->findById(?));
    }

    /**
     * One place to use the integration in.
     */
    private static function choice(
        DescribedService $service,
        string $label,
        IntegrationReach $reach,
        bool $isCurrent,
    ): ReaderChoiceData {
        $values = ['reach' => $reach];
        $action = PageActionData::ofCommand($label, ChooseIntegrationReachCommand::class, $service->id, $values);

        return ReaderChoiceData::ofAction($action, $isCurrent);
    }
}
