<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Extensions;

use App\Http\Data\PageActionData;
use App\Http\Enums\StateTone;
use Domain\Projects\Contracts\ProjectPagePart;
use Domain\Projects\Data\ProjectNoticeData;
use Domain\Projects\Data\ProjectPageData;
use Domain\Terminals\Commands\AllowTerminalChatContinuation\AllowTerminalChatContinuationCommand;
use Domain\Terminals\Events\TerminalChatEvent;
use Domain\Terminals\Menus\ChatAgentReader;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * The terminals that wait to go on with a chat of a project, each a notice on the project's page with its code and Allow.
 */
final readonly class ContinuationPagePart implements ProjectPagePart
{
    public function __construct(private ChatAgentReader $chatAgents) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(ProjectPageData $page, string $projectId): ProjectPageData
    {
        $chats = TerminalChat::query()->forProject($projectId)->waitingToContinue()->get()->values()->all();

        if ($chats === []) {
            return $page;
        }

        $agents = $this->chatAgents->agentsOf($chats);
        $shown = $page;

        foreach ($chats as $chat) {
            foreach (self::noticesOf($chat, $agents[$chat->agent_actor_id]->name) as $notice) {
                $shown = $shown->withNotice($notice);
            }
        }

        return $shown;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        return [TerminalChatEvent::class];
    }

    /**
     * The notice of a waiting terminal; none when the chat holds no code or machine of a terminal.
     *
     * @param  TerminalChat  $chat
     * @param  string  $name
     * @return list<ProjectNoticeData>
     */
    private static function noticesOf(TerminalChat $chat, string $name): array
    {
        $notices = [];

        foreach ($chat->continue_code as $code) {
            foreach ($chat->continue_machine as $machine) {
                $notices[] = self::noticeOf($chat, $name, $code, $machine);
            }
        }

        return $notices;
    }

    /**
     * One waiting terminal: the chat it goes on with and its machine, the code it shows, and Allow.
     */
    private static function noticeOf(TerminalChat $chat, string $name, string $code, string $machine): ProjectNoticeData
    {
        $words = [
            __('terminals.continuation.line', ['chat' => $name, 'machine' => $machine]),
            __('terminals.continuation.code', ['code' => $code]),
        ];

        $allow = PageActionData::ofCommand(
            __('terminals.continuation.allow'),
            AllowTerminalChatContinuationCommand::class,
            $chat->id,
            ['continueCode' => $code],
        );

        return ProjectNoticeData::from([
            'tone' => StateTone::Warn,
            'title' => __('terminals.continuation.notice_title'),
            'text' => implode(' · ', $words),
            'actions' => [$allow],
        ]);
    }
}
