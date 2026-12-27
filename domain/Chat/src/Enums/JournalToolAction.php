<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a journal tool does with a record, as its name ends, with the words the chat shows for it.
 */
enum JournalToolAction: string
{
    use ComparesSelf;

    case Create = 'create';
    case Update = 'update';
    case Delete = 'delete';
    case Add = 'add';
    case Remove = 'remove';
    case Read = 'read';
    case Index = 'index';
    case Answer = 'answer';
    case Start = 'start';
    case Stop = 'stop';
    case Archive = 'archive';
    case Call = 'call';
    case Copy = 'copy';
    case Import = 'import';
    case Rename = 'rename';
    case Reset = 'reset';
    case Restore = 'restore';
    case Retry = 'retry';
    case Save = 'save';

    /**
     * What a call that was carried out did with the record, such as Created a task.
     */
    public function done(string $record): string
    {
        return match ($this) {
            self::Create => __('chat.tool_action.done.create', ['record' => $record]),
            self::Update => __('chat.tool_action.done.update', ['record' => $record]),
            self::Delete => __('chat.tool_action.done.delete', ['record' => $record]),
            self::Add => __('chat.tool_action.done.add', ['record' => $record]),
            self::Remove => __('chat.tool_action.done.remove', ['record' => $record]),
            self::Read => __('chat.tool_action.done.read', ['record' => $record]),
            self::Index => __('chat.tool_action.done.index', ['record' => $record]),
            self::Answer => __('chat.tool_action.done.answer', ['record' => $record]),
            self::Start => __('chat.tool_action.done.start', ['record' => $record]),
            self::Stop => __('chat.tool_action.done.stop', ['record' => $record]),
            self::Archive => __('chat.tool_action.done.archive', ['record' => $record]),
            self::Call => __('chat.tool_action.done.call', ['record' => $record]),
            self::Copy => __('chat.tool_action.done.copy', ['record' => $record]),
            self::Import => __('chat.tool_action.done.import', ['record' => $record]),
            self::Rename => __('chat.tool_action.done.rename', ['record' => $record]),
            self::Reset => __('chat.tool_action.done.reset', ['record' => $record]),
            self::Restore => __('chat.tool_action.done.restore', ['record' => $record]),
            self::Retry => __('chat.tool_action.done.retry', ['record' => $record]),
            self::Save => __('chat.tool_action.done.save', ['record' => $record]),
        };
    }

    /**
     * What a call that was refused was to do with the record, such as Create a task.
     */
    public function asked(string $record): string
    {
        return match ($this) {
            self::Create => __('chat.tool_action.asked.create', ['record' => $record]),
            self::Update => __('chat.tool_action.asked.update', ['record' => $record]),
            self::Delete => __('chat.tool_action.asked.delete', ['record' => $record]),
            self::Add => __('chat.tool_action.asked.add', ['record' => $record]),
            self::Remove => __('chat.tool_action.asked.remove', ['record' => $record]),
            self::Read => __('chat.tool_action.asked.read', ['record' => $record]),
            self::Index => __('chat.tool_action.asked.index', ['record' => $record]),
            self::Answer => __('chat.tool_action.asked.answer', ['record' => $record]),
            self::Start => __('chat.tool_action.asked.start', ['record' => $record]),
            self::Stop => __('chat.tool_action.asked.stop', ['record' => $record]),
            self::Archive => __('chat.tool_action.asked.archive', ['record' => $record]),
            self::Call => __('chat.tool_action.asked.call', ['record' => $record]),
            self::Copy => __('chat.tool_action.asked.copy', ['record' => $record]),
            self::Import => __('chat.tool_action.asked.import', ['record' => $record]),
            self::Rename => __('chat.tool_action.asked.rename', ['record' => $record]),
            self::Reset => __('chat.tool_action.asked.reset', ['record' => $record]),
            self::Restore => __('chat.tool_action.asked.restore', ['record' => $record]),
            self::Retry => __('chat.tool_action.asked.retry', ['record' => $record]),
            self::Save => __('chat.tool_action.asked.save', ['record' => $record]),
        };
    }
}
