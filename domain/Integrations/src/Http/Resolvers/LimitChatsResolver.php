<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\DialogRequest;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Commands\LimitChats\LimitChatsCommand;
use Domain\Integrations\Data\LimitChatsFormData;
use Domain\Integrations\Data\LimitedChatData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccountReader;
use Domain\Integrations\Support\ChatProjectReader;
use Domain\Projects\Contracts\ProjectContract;
use Override;

/**
 * The older chats that still open every repository to an account, the newest first.
 *
 * @implements PageResolver<LimitChatsFormData>
 */
final readonly class LimitChatsResolver implements PageResolver
{
    /**
     * How many chats stand in the dialog; those beyond it come once these are limited.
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
    public function resolve(): LimitChatsFormData
    {
        $account = IntegrationAccount::query()->findOrFail($this->request->recordId());
        $ids = $this->chatAccounts->widerIds($account->id);

        rsort($ids);

        $chats = $this->inboxes->findManyById(array_slice($ids, 0, self::CHAT_LIMIT));
        $projects = $this->projects->projectsOf($chats->keys()->values()->all(), withRepository: false);

        $action = PageActionData::ofCommand(
            __('integrations.limit_chats.action'),
            LimitChatsCommand::class,
            $account->id,
        );

        $lines = $chats->sortByDesc('id')->map(static fn (InboxContract $chat): LimitedChatData => self::lineOf(
            $chat,
            Option::fromArraysValue($projects, $chat->id),
        ));

        return LimitChatsFormData::from([
            'chats' => $lines->values()->all(),
            'storeHref' => $action->href->get(),
        ]);
    }

    /**
     * The chat with the name of its project.
     *
     * @param  InboxContract  $chat
     * @param  Option<ProjectContract>  $project
     * @return LimitedChatData
     */
    private static function lineOf(InboxContract $chat, Option $project = new None()): LimitedChatData
    {
        return LimitedChatData::from([
            'key' => $chat->id,
            'name' => $chat->label,
            'project' => $project->map(static fn (ProjectContract $found): string => $found->name),
        ]);
    }
}
