<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\JournalTool;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Chat\Contracts\ToolMark;
use Illuminate\Support\Str;

/**
 * The words for a tool an agent used, from its source: a journal tool by its own label or else by its name, such as
 * Created a memory, a driver's tool by the driver's account provider, and any other tool as Used and its name.
 */
final readonly class ToolLabelReader
{
    /**
     * The past tense of each action word a journal tool name ends in.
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

    public function __construct(private AccountProviderRegistry $providers, private ToolMarkRegistry $toolMarks) {}

    /**
     * What a call of the tool did, in words.
     */
    public function labelOf(string $toolName): string
    {
        if (JournalTool::isNamed($toolName)) {
            return $this->journalLabelOf($toolName);
        }

        return $this->executableLabels()[$toolName] ?? __('chat.tool_label.named', ['tool_name' => $toolName]);
    }

    /**
     * What a call of the tool did, in words, for a tool the journal or a driver names: a registered tool of the journal,
     * or a driver's own tool; none for any other.
     *
     * @param  string  $toolName
     * @return Option<string>
     */
    public function knownLabelOf(string $toolName): Option
    {
        if (JournalTool::isNamed($toolName)) {
            $isRegistered = $this->toolMarks->markOf($toolName)->isDefined();

            return Option::fromValue($this->labelOf($toolName))->filter(static fn (): bool => $isRegistered);
        }

        return Option::fromArraysValue($this->executableLabels(), $toolName);
    }

    /**
     * The few words of the call a chat shows beside its label, such as what was searched on the web; none for a tool
     * whose input stays out of the chat.
     *
     * @param  string  $toolName
     * @param  Option<string>  $detail
     * @return Option<string>
     */
    public function publicDetailOf(string $toolName, Option $detail = new None()): Option
    {
        foreach ($this->providers->all() as $provider) {
            if (in_array($toolName, $provider->toolsWithPublicDetail(), true)) {
                return $detail;
            }
        }

        return new None();
    }

    /**
     * The output of the tool in a few words; none for a tool that does not say it.
     *
     * @param  string  $toolName
     * @param  string  $output
     * @return Option<string>
     */
    public function summaryOf(string $toolName, string $output): Option
    {
        foreach ($this->toolMarks->markOf($toolName) as $mark) {
            return $mark->summaryOf($output);
        }

        return new None();
    }

    /**
     * The words every account provider has for the tools of its driver, by tool name.
     *
     * @return array<string, string>
     */
    private function executableLabels(): array
    {
        $labels = [];

        foreach ($this->providers->all() as $provider) {
            $labels = [...$labels, ...$provider->toolLabels()];
        }

        return $labels;
    }

    /**
     * The words of a journal tool: those of its mark, or its name read as words.
     */
    private function journalLabelOf(string $toolName): string
    {
        $name = JournalTool::nameOf($toolName);

        return $this->toolMarks->markOf($toolName)
            ->flatMap(static fn (ToolMark $mark): Option => $mark->label())
            ->getOrCall(static fn (): string => self::wordsOf($name));
    }

    /**
     * A journal tool's name as words, subject first and action word last: notes_create is Created a note.
     */
    private static function wordsOf(string $name): string
    {
        $action = Str::afterLast($name, '_');

        return Option::fromArraysValue(self::PAST_TENSES, $action)->map(self::doneWordsOf($name, ?))
            ->getOrElse(__('chat.tool_label.journal'));
    }

    /**
     * A journal tool's words for the verb's past tense: Created a note.
     */
    private static function doneWordsOf(string $name, string $past): string
    {
        $subject = str_replace('_', ' ', Str::beforeLast($name, '_'));
        $record = Str::singular($subject);
        $startsWithVowel = Str::startsWith($record, ['a', 'e', 'i', 'o', 'u']);
        $article = $startsWithVowel ? 'an' : 'a';

        return "{$past} {$article} {$record}";
    }
}
