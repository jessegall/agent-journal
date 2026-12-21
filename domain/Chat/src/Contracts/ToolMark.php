<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Mcp\JournalTool;
use Domain\Chat\Dto\MarkPreview;
use Domain\Chat\Enums\MarkStep;

/**
 * One mark a chat shows for what an agent does: its key, its line, when it is written and the tools it stands for. A
 * tool no mark names shows as a plain request of its domain.
 */
abstract class ToolMark
{
    /**
     * The key of the mark, such as memory.saved.
     */
    abstract public function key(): string;

    /**
     * The words of the line.
     */
    abstract public function line(): string;

    /**
     * The icon beside the line.
     */
    public function icon(): Icon
    {
        return Icon::Journal;
    }

    /**
     * The tools the mark stands for; none for what happens without a tool.
     *
     * @return list<class-string<JournalTool>>
     */
    public function tools(): array
    {
        return [];
    }

    /**
     * When the chat writes the line.
     */
    public function step(): MarkStep
    {
        return MarkStep::Completed;
    }

    /**
     * Whether the line stands in the chat itself, such as Task created; any other is folded among the steps of its turn.
     */
    public function isInline(): bool
    {
        return false;
    }

    /**
     * Whether the record of a line that just came in opens beside the chat when nothing is open there, such as a new task.
     */
    public function opensPanel(): bool
    {
        return false;
    }

    /**
     * The words for several of these lines right after each other, with :count for how many, such as :count tasks
     * created; none for a line that always stands alone.
     *
     * @return Option<string>
     */
    public function groupLine(): Option
    {
        return new None();
    }

    /**
     * The class that writes the mark; none for a line written at the request itself.
     *
     * @return Option<class-string>
     */
    public function writer(): Option
    {
        return new None();
    }

    /**
     * The class that reads what the mark opens; none for a mark of public facts only.
     *
     * @return Option<class-string<MarkDialog>>
     */
    public function dialog(): Option
    {
        return new None();
    }

    /**
     * What a call of the tool did, in words, such as Wrote a message; none for a tool its name says enough of.
     *
     * @return Option<string>
     */
    public function label(): Option
    {
        return new None();
    }

    /**
     * The output of the tool in a few words; none for a tool whose output says nothing to a reader of the chat.
     *
     * @param  string  $output
     * @return Option<string>
     */
    public function summaryOf(string $output): Option
    {
        return new None();
    }

    /**
     * The version of the content the mark keeps for its dialog.
     */
    public function version(): int
    {
        return 1;
    }

    /**
     * The words and the icon of the line together.
     */
    final public function preview(): MarkPreview
    {
        return new MarkPreview($this->line(), $this->icon());
    }
}
