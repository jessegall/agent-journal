<?php

declare(strict_types=1);

namespace Domain\Chat\Marks;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Mcp\JournalTool;
use Domain\Chat\Contracts\MarkDialog;
use Domain\Chat\Contracts\ToolMark;
use Domain\Chat\Enums\MarkStep;
use Override;

/**
 * A mark made of the values it is given, such as the chat's own and the request of a tool that has no mark.
 */
final class PlainMark extends ToolMark
{
    /**
     * @param  string  $key
     * @param  string  $line
     * @param  Icon  $icon
     * @param  MarkStep  $step
     * @param  list<class-string<JournalTool>>  $tools
     * @param  Option<class-string>  $writer
     * @param  Option<class-string<MarkDialog>>  $dialog
     * @param  bool  $isInline  whether it stands in the chat itself, outside the folded steps
     */
    public function __construct(
        private readonly string $key,
        private readonly string $line,
        private readonly Icon $icon,
        private readonly MarkStep $step,
        private readonly array $tools = [],
        private readonly Option $writer = new None(),
        private readonly Option $dialog = new None(),
        private readonly bool $isInline = false,
    ) {}

    #[Override]
    public function key(): string
    {
        return $this->key;
    }

    #[Override]
    public function line(): string
    {
        return $this->line;
    }

    #[Override]
    public function icon(): Icon
    {
        return $this->icon;
    }

    #[Override]
    public function tools(): array
    {
        return $this->tools;
    }

    #[Override]
    public function step(): MarkStep
    {
        return $this->step;
    }

    #[Override]
    public function writer(): Option
    {
        return $this->writer;
    }

    #[Override]
    public function dialog(): Option
    {
        return $this->dialog;
    }

    #[Override]
    public function isInline(): bool
    {
        return $this->isInline;
    }
}
