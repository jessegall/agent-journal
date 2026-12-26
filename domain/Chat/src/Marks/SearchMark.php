<?php

declare(strict_types=1);

namespace Domain\Chat\Marks;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Mcp\Dto\SearchToolHit;
use App\Mcp\Tools\SearchTool;
use Domain\Chat\Contracts\ToolMark;
use Domain\Chat\Dto\SearchCount;
use Domain\Chat\Enums\MarkStep;
use Override;

/**
 * The mark of a search of the journal, summed up by how many messages or records it found.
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
        $hits = SearchToolHit::findAllIn($output)->getOrElse([]);
        $count = SearchCount::of(array_column($hits, 'messages'));
        $words = $count->isOfMessages ? 'chat.tool_label.messages' : 'chat.tool_label.results';

        return new Some(trans_choice($words, $count->total));
    }
}
