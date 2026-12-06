<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\NewChat;

use App\Accounts\Data\AccountListData;
use App\Accounts\Data\SignInReceiptData;
use App\Http\Attributes\Resolver;
use App\Http\Enums\PageData;
use App\Http\LiveEventList;
use App\Http\Pages\Accounts\Resolvers\AccountAddFormResolver;
use App\Http\Pages\Accounts\Resolvers\SignInReceiptResolver;
use App\Http\Pages\PageObject;
use App\Http\Pages\Projects\Resolvers\ProjectChoicesResolver;
use App\Profiles\ProfileKey;
use App\Profiles\Resources\ProfileResource;
use App\Projects\Data\ProjectChoiceData;
use Domain\Chat\Data\ChatData;
use Domain\Chat\Http\Pages\Chat\HasChatScroll;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatWindowResolver;
use Domain\Chat\Http\Pages\Resolvers\DefaultProfileKeyResolver;
use Domain\Chat\Http\Pages\Resolvers\ProfilesResolver;
use Domain\Chat\Http\Projects\ProjectDialogProvider;
use Domain\Chat\Http\Support\AgentList;
use Illuminate\Support\Collection;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The New chat page: the profiles a new chat's agent can start on, and the one selected until the owner picks another.
 */
#[TypeScript]
final class NewChatPage extends PageObject
{
    use HasChatScroll;

    public const string COMPONENT = 'chat/NewChat';

    #[Computed]
    public ClosureLazy|string $suggestedName {
        get => Lazy::closure($this->listing->suggestedName(...));
    }

    /**
     * @param  Collection<int, ProfileResource>  $profiles
     * @param  list<ProjectChoiceData>  $projectChoices
     */
    public function __construct(
        #[DataCollectionOf(ProfileResource::class), Resolver(ProfilesResolver::class)]
        public readonly ClosureLazy|Collection $profiles,
        #[Resolver(DefaultProfileKeyResolver::class)]
        public readonly ClosureLazy|ProfileKey $defaultProfileKey,
        #[DataCollectionOf(ProjectChoiceData::class), Resolver(ProjectChoicesResolver::class, invalidatedBy: LiveEventList::PAGE_CHANGES)]
        public readonly LiveProp|array $projectChoices,
        #[Ulid, Resolver(StartProjectIdResolver::class)]
        public readonly string|null $startProjectId,
        #[Resolver(ChatWindowResolver::class, invalidatedBy: LiveEventList::AGENT_ACTIVITY)]
        public readonly LiveProp|ChatData $chat,
        #[Hidden, FromContainer(AgentList::class)]
        public readonly AgentList $listing,
        #[Hidden, FromContainer(ProjectDialogProvider::class)]
        public readonly ProjectDialogProvider $dialog,
        #[Resolver(AccountAddFormResolver::class, invalidatedBy: LiveEventList::PAGE_CHANGES)]
        public readonly OptionalProp|AccountListData $addAccountForm,
        #[Resolver(SignInReceiptResolver::class, invalidatedBy: [PageData::SignInReceipts])]
        public readonly LiveProp|SignInReceiptData|null $signInReceipt,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    /**
     * The add-project dialog's props.
     *
     * @return array<string, mixed>
     */
    public function with(): array
    {
        $props = parent::with();
        $dialog = $this->dialog->onRequest();

        return [
            ...$props,
            ...$dialog,
            ...$this->scroll->properties(),
        ];
    }

    protected function tabTitle(): string
    {
        return 'New chat';
    }
}
