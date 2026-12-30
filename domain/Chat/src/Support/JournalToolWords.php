<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Mcp\Attributes\UseWords;
use Domain\Chat\Enums\JournalToolAction;
use Illuminate\Support\Str;

/**
 * What a call of a journal tool did, in words: those the tool gives itself, or its name read as words, so tasks_create
 * is Created a task, tasks_index is Listed tasks and plans_remove_task is Removed a task from a plan.
 */
final readonly class JournalToolWords
{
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
            ->orElse(self::doneWordsOf($name))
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
        return self::actionOf($name)
            ->map(static fn (JournalToolAction $action): string => $action->asked(self::recordOf($name, $action)));
    }

    /**
     * The words of a name that ends in its action, such as tasks_create or tasks_index; none for any other.
     *
     * @param  string  $name
     * @return Option<string>
     */
    private static function doneWordsOf(string $name): Option
    {
        return self::actionOf($name)
            ->map(static fn (JournalToolAction $action): string => $action->done(self::recordOf($name, $action)));
    }

    /**
     * The action the name ends in; none for any other name.
     *
     * @param  string  $name
     * @return Option<JournalToolAction>
     */
    private static function actionOf(string $name): Option
    {
        $last = Str::afterLast($name, '_');

        return Option::fromValue(JournalToolAction::tryFrom($last));
    }

    /**
     * What the action is about, as the words before it name it: one record, or all of them for a list.
     */
    private static function recordOf(string $name, JournalToolAction $action): string
    {
        $subject = str_replace('_', ' ', Str::beforeLast($name, '_'));

        if ($action->is(JournalToolAction::Index)) {
            return $subject;
        }

        return self::oneOf($subject);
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
        $parts = explode('_', $name);

        if (count($parts) < 3) {
            return new None();
        }

        $names = [
            'member' => self::oneOf(array_last($parts)),
            'holder' => self::oneOf(implode(' ', array_slice($parts, 0, -2))),
        ];

        return match (JournalToolAction::tryFrom($parts[count($parts) - 2])) {
            JournalToolAction::Add => new Some(__('chat.tool_action.added_to', $names)),
            JournalToolAction::Remove => new Some(__('chat.tool_action.removed_from', $names)),
            default => new None(),
        };
    }

    /**
     * One record of the subject, with its article: tasks is a task.
     */
    private static function oneOf(string $subject): string
    {
        $record = Str::singular($subject);

        if (Str::startsWith($record, ['a', 'e', 'i', 'o', 'u'])) {
            return __('chat.tool_action.one_with_vowel', ['record' => $record]);
        }

        return __('chat.tool_action.one', ['record' => $record]);
    }
}
