<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps which runs without a terminal are refused which tools, until the first of them is used.
 */
#[Scoped]
final readonly class RefusedTools
{
    private const string KEY = 'terminals.refused.';

    public function __construct(private Repository $cache) {}

    /**
     * @param  string  $runId
     * @param  string  $terminalChatId
     * @param  list<ToolType>  $tools
     * @return void
     */
    public function watch(string $runId, string $terminalChatId, array $tools): void
    {
        foreach ($tools as $tool) {
            $this->cache->put($this->keyOf($runId, $tool), $terminalChatId, now()->addDay());
        }
    }

    /**
     * The chat of the run when this is its first tool of those, after which the run is watched no more.
     *
     * @param  string  $runId
     * @param  ToolType  $tool
     * @return Option<string>
     */
    public function takeFirst(string $runId, ToolType $tool): Option
    {
        $chatId = Option::fromValue($this->cache->get($this->keyOf($runId, $tool)));

        if ($chatId->isDefined()) {
            foreach (ToolType::cases() as $type) {
                $this->cache->forget($this->keyOf($runId, $type));
            }
        }

        return $chatId;
    }

    /**
     * @param  string  $runId
     * @param  ToolType  $tool
     * @return string
     */
    private function keyOf(string $runId, ToolType $tool): string
    {
        return self::KEY."{$runId}.{$tool->value}";
    }
}
