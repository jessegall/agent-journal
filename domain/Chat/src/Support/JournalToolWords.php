<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\Option;
use App\Mcp\Attributes\UseWords;
use Illuminate\Support\Str;

/**
 * What a call of a journal tool did, in words: those the tool gives itself, or its name read as words, so tasks_create
 * is Created a task, tasks_index is Listed tasks and plans_remove_task is Removed a task from a plan.
 */
final readonly class JournalToolWords
{
    /**
     * The past tense of each action word in a journal tool name.
     */
    private const array PAST_TENSES = [
        'create' => 'Created',
        'update' => 'Updated',
        'delete' => 'Deleted',
        'add' => 'Added',
        'remove' => 'Removed',
        'read' => 'Read',
        'index' => 'Listed',
        'answer' => 'Answered',
        'start' => 'Started',
        'stop' => 'Stopped',
        'archive' => 'Archived',
        'call' => 'Called',
        'copy' => 'Copied',
        'import' => 'Imported',
        'rename' => 'Renamed',
        'reset' => 'Reset',
        'restore' => 'Restored',
        'retry' => 'Retried',
        'save' => 'Saved',
    ];

    /**
     * The words of the tool class that agents call by the name.
     *
     * @param  class-string  $class
     * @param  string  $name
     * @return string
     */
    public static function of(string $class, string $name): string
    {
        return UseWords::of($class)
            ->orElse(self::membershipWordsOf($name))
            ->orElse(self::actionWordsOf($name))
            ->getOrElse(__('chat.tool_label.journal'));
    }

    /**
     * What a call of the tool was to do, for one that was refused, such as Create a task; none for a name that does not
     * end in its action.
     *
     * @param  string  $name
     * @return Option<string>
     */
    public static function ofRequest(string $name): Option
    {
        $verbs = array_map(ucfirst(...), array_combine(array_keys(self::PAST_TENSES), array_keys(self::PAST_TENSES)));

        $words = [
            ...$verbs,
            'index' => 'List',
        ];

        return self::actionWordsOf($name, $words);
    }

    /**
     * The words of a name that ends in its action, such as tasks_create or tasks_index; none for any other.
     *
     * @param  string  $name
     * @param  array<string, string>  $verbs  the word for each action
     * @return Option<string>
     */
    private static function actionWordsOf(string $name, array $verbs = self::PAST_TENSES): Option
    {
        $action = Str::afterLast($name, '_');
        $subject = str_replace('_', ' ', Str::beforeLast($name, '_'));

        if ($action === 'index') {
            $object = $subject;
        } else {
            $object = self::oneOf($subject);
        }

        return Option::fromArraysValue($verbs, $action)
            ->map(static fn (string $verb): string => "{$verb} {$object}");
    }

    /**
     * The words of a name that puts one record in another or takes it out, such as inboxes_add_member; none for any
     * other.
     *
     * @param  string  $name
     * @return Option<string>
     */
    private static function membershipWordsOf(string $name): Option
    {
        $directions = [
            'add' => 'to',
            'remove' => 'from',
        ];

        $parts = explode('_', $name);
        $action = $parts[count($parts) - 2] ?? '';

        return Option::fromArraysValue(
            $directions,
            $action,
        )->map(static function (string $direction) use ($parts, $action): string {
            $past = self::PAST_TENSES[$action];
            $object = self::oneOf(array_last($parts));
            $holder = self::oneOf(implode(' ', array_slice($parts, 0, -2)));

            return "{$past} {$object} {$direction} {$holder}";
        });
    }

    /**
     * One record of the subject, with its article: tasks is a task.
     */
    private static function oneOf(string $subject): string
    {
        $record = Str::singular($subject);
        $article = Str::startsWith($record, ['a', 'e', 'i', 'o', 'u']) ? 'an' : 'a';

        return "{$article} {$record}";
    }
}
