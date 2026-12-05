<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\NewChat;

use App\Accounts\Data\AccountListData;
use App\Http\Contracts\LivePageProps;
use App\Http\Enums\PageData;
use App\Http\LiveEvents;
use App\Http\Pages\Accounts\Resolvers\AccountAddFormResolver;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\PageObject;
use App\Http\Pages\Projects\ProjectDialogProps;
use App\Http\Pages\Projects\Resolvers\ProjectChoicesResolver;
use App\Http\Pages\Resolvers\DefaultProfileKeyResolver;
use App\Http\Pages\Resolvers\ProfilesResolver;
use App\Profiles\Resources\ProfileResource;
use App\Projects\Data\ProjectChoiceData;
use Domain\Chat\Data\ChatWindowData;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatWindowResolver;
use Illuminate\Support\Collection;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The New chat page: the profiles a new chat's agent can start on, and the one selected until the owner picks another.
 */
#[TypeScript]
final class NewChatPage extends PageObject
{
    public const string COMPONENT = 'chat/NewChat';

    /**
     * @param  Collection<int, ProfileResource>  $profiles
     * @param  list<ProjectChoiceData>  $projectChoices
     */
    public function __construct(
        #[DataCollectionOf(ProfileResource::class), Resolver(ProfilesResolver::class)]
        public readonly ClosureLazy|Collection $profiles,
        #[Resolver(DefaultProfileKeyResolver::class)]
        public readonly string $defaultProfileKey,
        #[DataCollectionOf(ProjectChoiceData::class), Resolver(ProjectChoicesResolver::class, live: LiveEvents::PAGE_CHANGES)]
        public readonly LiveProp|array $projectChoices,
        #[Ulid, Resolver(StartProjectIdResolver::class)]
        public readonly string|null $startProjectId,
        #[Resolver(ChatWindowResolver::class, live: LiveEvents::AGENT_ACTIVITY)]
        public readonly LiveProp|ChatWindowData $chat,
        #[Hidden, FromContainer(ProjectDialogProps::class)]
        public readonly ProjectDialogProps $dialog,
        #[Resolver(AccountAddFormResolver::class, live: LiveEvents::PAGE_CHANGES)]
        public readonly OptionalProp|AccountListData $addAccountForm,
        #[Hidden, FromContainer(LivePageProps::class)]
        public readonly LivePageProps $live,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    /**
     * The add-project dialog's props and the version of the sign-ins.
     *
     * @return array<string, mixed>
     */
    public function with(): array
    {
        $receipts = PageData::SignInReceipts;

        $props = parent::with();
        $dialog = $this->dialog->onRequest();

        return [
            ...$props,
            ...$dialog,
            $receipts->value => $this->live->version($receipts),
        ];
    }

    protected function tabTitle(): string
    {
        return 'New chat';
    }
}
