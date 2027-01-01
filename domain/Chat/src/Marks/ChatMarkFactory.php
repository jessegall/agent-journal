<?php

declare(strict_types=1);

namespace Domain\Chat\Marks;

use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Mcp\Tools\StartProcessTool;
use Domain\Chat\Contracts\ToolMark;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Listeners\MarkCutOffRun;
use Domain\Chat\Listeners\MarkProcessOfChat;
use Domain\Chat\Listeners\MarkSessionStart;
use Domain\Chat\Listeners\MarkStoppedRun;
use Domain\Chat\Listeners\MarkTurnDone;
use Domain\Chat\Mcp\Tools\CreateChatMarkTool;
use Domain\Chat\Support\CompactionLine;
use Domain\Chat\Support\ToolMarkReader;
use Domain\Core\Agents\Mcp\Tools\CreateManyMessagesTool;
use Domain\Core\Inboxes\Mcp\Tools\AddMessageReactionTool;
use Domain\Core\Inboxes\Mcp\Tools\CreateMessageTool;
use Domain\Core\Inboxes\Mcp\Tools\RemoveMessageReactionTool;

/**
 * Makes the marks the chat writes itself: those of a run and a process, and the request of a tool that has no mark.
 */
final readonly class ChatMarkFactory
{
    /**
     * The key of every request, which is written from the request itself and never by its key.
     */
    private const string REQUEST = 'request';

    /**
     * The marks of a run, of a process of the chat and of the agent's own line.
     *
     * @return list<ToolMark>
     */
    public static function ofChat(): array
    {
        return [
            new PlainMark(
                'chat.working',
                __('chat.mark.request'),
                Icon::Speech,
                MarkStep::Manual,
                [CreateChatMarkTool::class],
            ),
            // The message or the reaction itself stands in the chat, so it has no line of its own.
            new PlainMark(
                'message.sent',
                __('chat.mark.message_sent'),
                Icon::Speech,
                MarkStep::Manual,
                [
                    CreateMessageTool::class,
                    CreateManyMessagesTool::class,
                    AddMessageReactionTool::class,
                    RemoveMessageReactionTool::class,
                ],
            ),
            new PlainMark(
                ToolMarkReader::START,
                __('chat.mark.start'),
                Icon::Done,
                MarkStep::Lifecycle,
                writer: new Some(MarkSessionStart::class),
                dialog: new Some(SessionDialog::class),
            ),
            new PlainMark(
                ToolMarkReader::COMPACT,
                __('chat.mark.compact'),
                Icon::Done,
                MarkStep::Lifecycle,
                writer: new Some(CompactionLine::class),
            ),
            new PlainMark(
                ToolMarkReader::COMPACTING,
                __('chat.mark.compacting'),
                Icon::Compacted,
                MarkStep::Lifecycle,
                writer: new Some(CompactionLine::class),
            ),
            new PlainMark(
                ToolMarkReader::COMPACTION_LEFT,
                __('chat.mark.compaction_stopped'),
                Icon::Compacted,
                MarkStep::Lifecycle,
                writer: new Some(CompactionLine::class),
            ),
            new PlainMark(
                ToolMarkReader::DONE,
                __('chat.mark.done'),
                Icon::Done,
                MarkStep::Lifecycle,
                writer: new Some(MarkTurnDone::class),
            ),
            new PlainMark(
                ToolMarkReader::STOPPED,
                __('chat.mark.stopped'),
                Icon::Stop,
                MarkStep::Lifecycle,
                writer: new Some(MarkStoppedRun::class),
                isInline: true,
            ),
            new PlainMark(
                ToolMarkReader::RESTARTED,
                __('chat.mark.restarted'),
                Icon::Restart,
                MarkStep::Lifecycle,
                writer: new Some(MarkCutOffRun::class),
                isInline: true,
            ),
            new PanicMark(),
            new PlainMark(
                ToolMarkReader::PROCESS,
                __('chat.mark.process'),
                Icon::Terminal,
                MarkStep::Process,
                writer: new Some(MarkProcessOfChat::class),
                dialog: new Some(ProcessDialog::class),
            ),
        ];
    }

    /**
     * The mark of the tool that starts a process, whose line is the process card.
     */
    public static function ofProcess(): ToolMark
    {
        return new PlainMark(
            'process',
            __('chat.action_marks.process'),
            Icon::Terminal,
            MarkStep::Process,
            [StartProcessTool::class],
        );
    }

    /**
     * The request of a tool that has no mark, in the words of the tool: Created a plan for plans_create.
     */
    public static function ofRequest(string $words, Icon $icon): ToolMark
    {
        return new PlainMark(self::REQUEST, $words, $icon, MarkStep::Request);
    }
}
