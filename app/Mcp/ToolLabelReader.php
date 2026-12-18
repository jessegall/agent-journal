<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Drivers\JournalTool;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Mcp\Contracts\LabelledTool;
use App\Mcp\Contracts\SummarizedTool;
use Illuminate\Support\Str;
use Laravel\Mcp\Server\Tool;

/**
 * The words for a tool an agent used, from its source: a journal tool by its own label or else by its name, such as
 * Created a memory, a program's tool by the program's account provider, and any other tool as Used and its name.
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

    public function __construct(private AccountProviderRegistry $providers) {}

    /**
     * What a call of the tool did, in words.
     */
    public function labelOf(string $toolName): string
    {
        if (JournalTool::isNamed($toolName)) {
            return self::journalLabelOf(JournalTool::nameOf($toolName));
        }

        return $this->programLabels()[$toolName] ?? __('core.mcp.tool_label.label_of', ['tool_name' => $toolName]);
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
            $isRegistered = JournalServer::toolNamed(JournalTool::nameOf($toolName))->isDefined();

            return Option::fromValue($this->labelOf($toolName))->filter(static fn (): bool => $isRegistered);
        }

        return Option::fromArraysValue($this->programLabels(), $toolName);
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
        if (! JournalTool::isNamed($toolName)) {
            return None::create();
        }

        $tool = JournalServer::toolNamed(JournalTool::nameOf($toolName));

        return $tool->flatMap(static fn (Tool $named): Option => self::summaryBy($named, $output));
    }

    /**
     * The output summed up by the tool itself; none for a tool without them.
     *
     * @param  Tool  $tool
     * @param  string  $output
     * @return Option<string>
     */
    private static function summaryBy(Tool $tool, string $output): Option
    {
        if ($tool instanceof SummarizedTool) {
            return new Some($tool->summaryOf($output));
        }

        return None::create();
    }

    /**
     * The label a tool gives itself; none for a tool its name says enough of.
     *
     * @param  Tool  $tool
     * @return Option<string>
     */
    private static function declaredLabelOf(Tool $tool): Option
    {
        if ($tool instanceof LabelledTool) {
            return new Some($tool->label());
        }

        return None::create();
    }

    /**
     * The words every account provider has for the tools of its program, by tool name.
     *
     * @return array<string, string>
     */
    private function programLabels(): array
    {
        $labels = [];

        foreach ($this->providers->all() as $provider) {
            $labels = [
                ...$labels,
                ...$provider->toolLabels(),
            ];
        }

        return $labels;
    }

    /**
     * The words of a journal tool: its own label, or its name read as words.
     */
    private static function journalLabelOf(string $name): string
    {
        return JournalServer::toolNamed($name)
            ->flatMap(self::declaredLabelOf(...))
            ->getOrCall(static fn (): string => self::wordsOf($name));
    }

    /**
     * A journal tool's name as words, subject first and action word last: notes_create is Created a note.
     */
    private static function wordsOf(string $name): string
    {
        $action = Str::afterLast($name, '_');
        $past = Option::fromArraysValue(self::PAST_TENSES, $action);

        return $past->map(static fn (string $done): string => self::doneWordsOf($name, $done))
            ->getOrElse(__('core.mcp.tool_label.unknown_journal_tool'));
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
