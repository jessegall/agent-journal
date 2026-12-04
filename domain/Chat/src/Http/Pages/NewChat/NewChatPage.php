<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\NewChat;

use App\Accounts\AccountList;
use App\Http\Contracts\LivePageProps;
use App\Http\Enums\PageData;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\PageObject;
use App\Http\Pages\Projects\ProjectDialogProps;
use App\Http\Pages\Projects\Resolvers\ProjectChoicesResolver;
use App\Http\Pages\Resolvers\DefaultProfileResolver;
use App\Http\Pages\Resolvers\StartableProfilesResolver;
use App\Profiles\Resources\ProfileResource;
use App\Projects\Data\ProjectChoiceData;
use Domain\Chat\Support\ChatWindowProp;
use Illuminate\Support\Collection;
use Inertia\ResponseFactory;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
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
        #[DataCollectionOf(ProfileResource::class), Resolver(StartableProfilesResolver::class)]
        public readonly Collection $profiles,
        #[Resolver(DefaultProfileResolver::class)]
        public readonly string $selectedProfileKey,
        #[DataCollectionOf(ProjectChoiceData::class), Resolver(ProjectChoicesResolver::class)]
        public readonly array $projectChoices,
        #[Ulid, Resolver(StartProjectIdResolver::class)]
        public readonly string|null $selectedProjectId,
        #[Hidden, FromContainer(ChatWindowProp::class)]
        public readonly ChatWindowProp $window,
        #[Hidden, FromContainer(ProjectDialogProps::class)]
        public readonly ProjectDialogProps $dialog,
        #[Hidden, FromContainer(AccountList::class)]
        public readonly AccountList $accounts,
        #[Hidden, FromContainer(ResponseFactory::class)]
        public readonly ResponseFactory $inertia,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    /**
     * @return list<string>
     */
    protected function liveProps(): array
    {
        return ['projectChoices'];
    }

    /**
     * The add-project dialog's props, the add-account dialog's form, read only when the owner opens it from the
     * account row, and the chat window beside the form.
     *
     * @return array<string, mixed>
     */
    protected function extraProps(LivePageProps $live): array
    {
        $receipts = PageData::SignInReceipts;
        $addAccountForm = $this->inertia->optional($this->accounts->addForm(...));

        return [
            ...$this->dialog->onRequest(),
            'addAccountForm' => $live->mark($addAccountForm),
            $receipts->value => $live->version($receipts),
            'chat' => $this->window->live($live),
        ];
    }

    protected function tabTitle(): string
    {
        return 'New chat';
    }
}
