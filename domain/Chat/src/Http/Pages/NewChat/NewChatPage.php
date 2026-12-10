<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\NewChat;

use App\Deprecated\Accounts\Data\AccountListData;
use App\Deprecated\Accounts\Data\SignInReceiptData;
use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Data\RunningCommandData;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\LiveEventList;
use App\Deprecated\Http\PagePropertySet;
use App\Deprecated\Http\Pages\Accounts\Resolvers\AccountAddFormDataResolver;
use App\Deprecated\Http\Pages\Accounts\Resolvers\SignInReceiptDataResolver;
use App\Deprecated\Http\Pages\PageObject;
use App\Deprecated\Http\Pages\Projects\Resolvers\ProjectChoicesDataResolver;
use App\Deprecated\Http\Requests\Accounts\SignInReceiptRequest;
use App\Deprecated\Projects\Data\ProjectChoiceData;
use App\Deprecated\Sessions\Data\StartableProfileData;
use Domain\Chat\Data\AgentLogLineData;
use Domain\Chat\Data\ChatMembersData;
use Domain\Chat\Data\ConversationHeaderData;
use Domain\Chat\Http\ChatLiveEventList;
use Domain\Chat\Http\Pages\Chat\HasChatScroll;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatDebugLinesDataResolver;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatMembersDataResolver;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatRunningCommandDataResolver;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatUnreadCountDataResolver;
use Domain\Chat\Http\Pages\Chat\Resolvers\ConversationHeaderDataResolver;
use Domain\Chat\Http\Pages\NewChat\Resolvers\SuggestedNameDataResolver;
use Domain\Chat\Http\Pages\Resolvers\ProfilesDataResolver;
use Domain\Chat\Http\Projects\ProjectDialogProvider;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Support\ChatScrollSource;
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
 *
 * @deprecated
 */
#[TypeScript]
final class NewChatPage extends PageObject
{
    use HasChatScroll;

    public const string COMPONENT = 'chat/NewChat';

    /**
     * @param  Collection<int, StartableProfileData>  $profiles
     * @param  list<ProjectChoiceData>  $projectChoices
     * @param  OptionalProp|list<AgentLogLineData>  $debugLines  The diagnostics, read only when the viewer asks.
     */
    public function __construct(
        #[DataCollectionOf(StartableProfileData::class), DataResolver(ProfilesDataResolver::class)]
        public readonly ClosureLazy|Collection $profiles,
        #[DataCollectionOf(ProjectChoiceData::class), DataResolver(ProjectChoicesDataResolver::class, invalidatedBy: [PageData::Projects])]
        public readonly LiveProp|array $projectChoices,
        #[Ulid, DataResolver(StartProjectIdDataResolver::class)]
        public readonly string|null $startProjectId,
        #[DataResolver(ConversationHeaderDataResolver::class, invalidatedBy: LiveEventList::AGENT_ACTIVITY)]
        public readonly LiveProp|ConversationHeaderData $conversation,
        #[DataResolver(
            ChatMembersDataResolver::class,
            invalidatedBy: ChatLiveEventList::CHAT_MEMBERS,
            subjectRequest: ChatRequest::class,
        )]
        public readonly LiveProp|ChatMembersData|null $members,
        #[DataResolver(
            ChatUnreadCountDataResolver::class,
            invalidatedBy: ChatLiveEventList::CHAT_UNREAD,
            subjectRequest: ChatRequest::class,
        )]
        public readonly LiveProp|int|null $unreadCount,
        #[DataResolver(
            ChatRunningCommandDataResolver::class,
            invalidatedBy: ChatLiveEventList::CHAT_COMMAND,
            subjectRequest: ChatRequest::class,
        )]
        public readonly LiveProp|RunningCommandData|null $runningCommand,
        #[DataCollectionOf(AgentLogLineData::class), DataResolver(ChatDebugLinesDataResolver::class)]
        public readonly OptionalProp|array $debugLines,
        #[DataResolver(SuggestedNameDataResolver::class)]
        public readonly ClosureLazy|string $suggestedName,
        #[Hidden, FromContainer(ProjectDialogProvider::class)]
        public readonly ProjectDialogProvider $dialog,
        #[DataResolver(AccountAddFormDataResolver::class, invalidatedBy: [PageData::Accounts])]
        public readonly OptionalProp|AccountListData $addAccountForm,
        #[DataResolver(
            SignInReceiptDataResolver::class,
            invalidatedBy: [PageData::SignInReceipts],
            subjectRequest: SignInReceiptRequest::class,
        )]
        public readonly LiveProp|SignInReceiptData|null $signInReceipt = null,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    /**
     * The add-project dialog's values for a viewer who may create a project, and the scroll values of the occurrences
     * this visit names.
     */
    protected function contributePageProperties(PagePropertySet $fields): void
    {
        $fields->add(ProjectDialogProvider::class, $this->dialog->onRequest());
        $fields->add(ChatScrollSource::class, $this->scroll->properties());
    }

    protected function tabTitle(): string
    {
        return 'New chat';
    }
}
