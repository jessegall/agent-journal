<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\DialogRequest;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Commands\NarrowOlderChats\NarrowOlderChatsCommand;
use Domain\Integrations\Data\NarrowChatsFormData;
use Domain\Integrations\Data\NarrowedChatData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccountReader;
use Domain\Integrations\Support\ChatProjectReader;
use Domain\Projects\Contracts\ProjectContract;
use Override;

/**
 * The older chats that still open every repository to an account, the newest first.
 *
 * @implements PageResolver<NarrowChatsFormData>
 */
final readonly class NarrowChatsResolver implements PageResolver
{
    /**
     * How many chats stand in the dialog; those beyond it come once these are narrowed.
     */
    private const int CHAT_LIMIT = 100;

    public function __construct(
        private DialogRequest $request,
        private ChatAccountReader $chatAccounts,
        private ChatProjectReader $projects,
        private InboxesApi $inboxes,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): NarrowChatsFormData
    {
        $account = IntegrationAccount::query()->findOrFail($this->request->recordId());
        $ids = $this->chatAccounts->widerIds($account);

        rsort($ids);

        $chats = $this->inboxes->findManyById(array_slice($ids, 0, self::CHAT_LIMIT));
        $action = PageActionData::ofCommand(
            __('integrations.narrow_chats.action'),
            NarrowOlderChatsCommand::class,
            $account->id,
        );

        return new NarrowChatsFormData(
            $chats->sortByDesc('id')->map($this->lineOf(...))->values()->all(),
            $action->href->get(),
        );
    }

    /**
     * The chat with the name of its project.
     */
    private function lineOf(InboxContract $chat): NarrowedChatData
    {
        $project = $this->projects->projectOf($chat->id);

        return new NarrowedChatData(
            $chat->id,
            $chat->label,
            $project->map(static fn (ProjectContract $found): string => $found->name),
        );
    }
}
