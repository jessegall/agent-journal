<?php

declare(strict_types=1);

namespace Domain\Chat\Marks;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Mcp\Dto\SearchToolHit;
use App\Mcp\Tools\SearchTool;
use Domain\Chat\Contracts\ToolMark;
use Domain\Chat\Enums\MarkStep;
use Override;

/**
 * The mark of a search of the journal, summed up by how many records it found.
 */
final class SearchMark extends ToolMark
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'search';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function line(): string
    {
        return __('chat.action_marks.journal');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tools(): array
    {
        return [SearchTool::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function step(): MarkStep
    {
        return MarkStep::Request;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function label(): Option
    {
        return new Some(__('chat.tool_label.search'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function summaryOf(string $output): Option
    {
        $count = self::hitCountIn($output);

        return new Some(trans_choice('chat.tool_label.results', $count));
    }

    /**
     * How many hits the output lists; none for an output that is no list, such as a refusal.
     */
    private static function hitCountIn(string $output): int
    {
        $isList = str_starts_with(ltrim($output), '[');

        if (! $isList) {
            return 0;
        }

        return count(SearchToolHit::collect(json_decode($output, true)));
    }
}
