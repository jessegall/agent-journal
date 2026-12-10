<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Data;

use Spatie\LaravelData\Data;
use App\Deprecated\Mcp\Data\NextAction;

/**
 * One owner's part of the caller's overview: a title, its counts and the call that lists what they count.
 *
 * @deprecated
 */
final class OverviewSection extends Data
{
    /**
     * @param  array<string, int>  $counts
     */
    public function __construct(
        public readonly string $title,
        public readonly array $counts,
        public readonly NextAction $nextAction,
    ) {}

    /**
     * How many open records the caller holds, and the call that lists them by their open states.
     *
     * @param  list<string>  $openStates
     */
    public static function held(string $title, int $held, string $listTool, array $openStates): self
    {
        return new self($title, ['held' => $held], new NextAction($listTool, ['states' => $openStates]));
    }

    /**
     * @return array{
     *   title: string,
     *   counts: array<string, int>,
     *   next_action: array{tool: string, arguments: array<string, mixed>},
     * }
     */
    public function structuredContent(): array
    {
        return [
            'title' => $this->title,
            'counts' => $this->counts,
            'next_action' => $this->nextAction->structuredContent(),
        ];
    }
}
