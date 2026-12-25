<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Data\ChatIntegrationData;
use Domain\Integrations\Data\ChatIntegrationsData;
use Domain\Integrations\Dto\TurnChats;
use Domain\Integrations\Enums\ChatIntegrationSwitch;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Http\Cards\IntegrationsCard;
use Domain\Integrations\Models\ChatGithubAccount;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationAccount;
use Override;

/**
 * The integrations of the chat's owner, as the chat's Integrations card lists them.
 *
 * @implements PageResolver<ChatIntegrationsData>
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatIntegrationsResolver implements PageResolver
{
    public function __construct(
        private ChatRequest $request,
        private InboxesApi $inboxes,
        private ActorResolver $actors,
        private CurrentActor $current,
    ) {}

    /**
     * The owner's accounts, the described ones with their switch; nothing for a chat nobody owns.
     */
    #[Override]
    public function resolve(): ChatIntegrationsData
    {
        $chatId = $this->request->record()->id;
        $owner = $this->inboxes->findOrFailById($chatId)->ownerActorId;
        $isOwner = $owner->select($this->current->actor()->actorId())->isDefined();

        $accounts = IntegrationAccount::query()
            ->forOwners([...$owner])
            ->usedInOneOf([$chatId])
            ->withDescribedService()
            ->orderBy('number')
            ->get();

        $chosenId = ChatGithubAccount::query()->forChat($chatId)->option()
            ->map(static fn (ChatGithubAccount $chosen): string => $chosen->account_id);

        return ChatIntegrationsData::from([
            'ownerName' => $owner->map(
                fn (string $ownerId): string => $this->actors->actorOf($ownerId)->name(),
            )->getOrElse(''),
            'isOwner' => $isOwner,
            'items' => $accounts
                ->map(self::itemOf(?, $chatId, $isOwner, $chosenId))
                ->values()
                ->all(),
            'manageHref' => route('integrations.index'),
        ]);
    }

    /**
     * Whether the viewer owns the chat and has to sign in to one of the integrations.
     */
    public function needsSignIn(): bool
    {
        $viewerId = $this->current->actor()->actorId();

        return $this->request->record()->ownerActorId->select($viewerId)->isDefined()
            && IntegrationAccount::query()
                ->where('owner_actor_id', $viewerId)
                ->withStatus(IntegrationAccountStatus::Waiting)
                ->exists();
    }

    /**
     * The account as a row, with how many of its actions read and how many do more.
     *
     * @param  IntegrationAccount  $account
     * @param  string  $chatId
     * @param  bool  $isOwner
     * @param  Option<string>  $chosenId  the GitHub account the chat works with
     * @return ChatIntegrationData
     */
    private static function itemOf(
        IntegrationAccount $account,
        string $chatId,
        bool $isOwner,
        Option $chosenId = new None(),
    ): ChatIntegrationData {
        $service = Option::fromValue($account->describedService);
        $actions = $service->map(static fn (DescribedService $found): array => $found->definition->actions)->getOrElse([]);

        $isBuiltIn = $service->isEmpty();
        $title = $account->service_name;

        if ($isBuiltIn) {
            $title = $account->title();
        }

        $chats = new TurnChats([$chatId]);

        $isOn = $service->map(static fn (DescribedService $found): bool => $found->allowsAllIn($chats))
            ->getOrElse($chosenId->select($account->id)->isDefined());

        $reads = count(array_filter($actions, static fn ($action): bool => $action->isRead));

        return ChatIntegrationData::from([
            'key' => $account->id,
            'name' => $title,
            'state' => $account->readiness()->label(),
            'needsSignIn' => $account->status->isNot(IntegrationAccountStatus::Connected),
            'isBuiltIn' => $isBuiltIn,
            'reads' => $reads,
            'changes' => count($actions) - $reads,
            'isOn' => $isOn,
            'href' => route('integrations.show', ['integration' => $account->id]),
            'switch' => self::switchOf($account, $isBuiltIn)->map(
                static fn (ChatIntegrationSwitch $switch): PageActionData => self::actionOf(
                    $switch,
                    route($switch->routeFrom($isOn), [
                        'inbox' => $chatId,
                        'integration' => $account->id,
                    ]),
                    $isOwner,
                ),
            ),
        ]);
    }

    /**
     * What the switch of the account does; none for a built-in one the agents of a chat cannot work with.
     *
     * @param  IntegrationAccount  $account
     * @param  bool  $isBuiltIn
     * @return Option<ChatIntegrationSwitch>
     */
    private static function switchOf(IntegrationAccount $account, bool $isBuiltIn): Option
    {
        if (! $isBuiltIn) {
            return new Some(ChatIntegrationSwitch::AllowAll);
        }

        return Option::when($account->canClone(), ChatIntegrationSwitch::UseGithub);
    }

    /**
     * The action the switch takes; for anyone but the owner it stays, held back with the reason.
     */
    private static function actionOf(ChatIntegrationSwitch $switch, string $href, bool $isOwner): PageActionData
    {
        $action = PageActionData::post($switch->label(), $href, [IntegrationsCard::valueName('integrations')]);

        if ($isOwner) {
            return $action;
        }

        return $action->withDisabledReason(__('integrations.frontend.chat_panel.owner_only'));
    }
}
