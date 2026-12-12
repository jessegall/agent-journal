<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use Illuminate\Support\Str;
use PhpOption\Option;

/**
 * The words a chat shows for a tool an agent used: a journal tool by what it did, such as Created a memory, the
 * program's own tools by what they do, such as Ran a command, and any other tool as Used and its name.
 */
final class ToolUseLabel
{
    private const string JOURNAL_PREFIX = 'mcp__journal__';

    /**
     * The words of journal tools that read better than their verb and subject.
     */
    private const array JOURNAL_WORDS = [
        'search' => 'Searched the journal',
        'messages_create' => 'Wrote a message',
        'questions_create' => 'Asked a question',
        'task_logs_create' => 'Logged on a task',
    ];

    /**
     * The past tense of each verb a journal tool name ends in.
     */
    private const array PAST_TENSES = [
        'create' => 'Created',
        'update' => 'Updated',
        'delete' => 'Deleted',
        'add' => 'Added',
        'remove' => 'Removed',
        'read' => 'Read',
        'list' => 'Listed',
        'answer' => 'Answered',
        'start' => 'Started',
        'stop' => 'Stopped',
    ];

    /**
     * The words of the agent program's own tools, by tool name.
     */
    private const array PROGRAM_WORDS = [
        'Bash' => 'Ran a command',
        'shell' => 'Ran a command',
        'exec_command' => 'Ran a command',
        'Read' => 'Read a file',
        'Edit' => 'Changed a file',
        'MultiEdit' => 'Changed a file',
        'apply_patch' => 'Changed a file',
        'Write' => 'Wrote a file',
        'Grep' => 'Searched the files',
        'Glob' => 'Searched the files',
        'WebFetch' => 'Read a web page',
        'WebSearch' => 'Searched the web',
        'Task' => 'Started a subagent',
        'Agent' => 'Started a subagent',
        'ToolSearch' => 'Loaded tools',
    ];

    private const string UNKNOWN_JOURNAL_TOOL = 'Used the journal';

    /**
     * The words the chat shows for the tool.
     *
     * @return string
     */
    public static function of(string $toolName): string
    {
        if (str_starts_with($toolName, self::JOURNAL_PREFIX)) {
            $journalTool = Str::after($toolName, self::JOURNAL_PREFIX);

            return self::JOURNAL_WORDS[$journalTool] ?? self::journalWordsOf($journalTool);
        }

        return self::PROGRAM_WORDS[$toolName] ?? "Used {$toolName}";
    }

    /**
     * The tool's own name, a journal tool's without the journal's prefix: tasks_create.
     */
    public static function nameOf(string $toolName): string
    {
        return Str::chopStart($toolName, self::JOURNAL_PREFIX);
    }

    /**
     * A journal tool's words from its name, subject first and verb last: tasks_create is Created a task.
     *
     * @return string
     */
    private static function journalWordsOf(string $journalTool): string
    {
        $verb = Str::afterLast($journalTool, '_');
        $past = Option::fromArraysValue(self::PAST_TENSES, $verb);

        return $past->map(static fn (string $done): string => self::doneWordsOf($journalTool, $done))
            ->getOrElse(self::UNKNOWN_JOURNAL_TOOL);
    }

    /**
     * A journal tool's words for the verb's past tense: Created a task.
     */
    private static function doneWordsOf(string $journalTool, string $past): string
    {
        $subject = str_replace('_', ' ', Str::beforeLast($journalTool, '_'));
        $record = Str::singular($subject);
        $startsWithVowel = Str::startsWith($record, ['a', 'e', 'i', 'o', 'u']);
        $article = $startsWithVowel ? 'an' : 'a';

        return "{$past} {$article} {$record}";
    }
}
