<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Mcp\Attributes\AlwaysLoaded;
use App\Mcp\ToolIndex;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AlwaysLoaded::class)]
final class AlwaysLoadedToolsTest extends EngineTestCase
{
    /**
     * The most characters of these tools together, a part of what all of them would take.
     */
    private const int MOST_CHARACTERS = 20_000;

    public function test_only_the_tools_every_agent_uses_stand_ready_from_the_start(): void
    {
        $tools = array_map(
            fn (string $class): array => $this->app->make($class)->toArray(),
            $this->app->make(ToolIndex::class)->classes(),
        );

        $ready = array_filter(
            $tools,
            static fn (array $tool): bool => $tool['_meta']['anthropic/alwaysLoad'] ?? false,
        );

        $names = array_column($ready, 'name');

        sort($names);

        $this->assertSame([
            'memories_create',
            'memory_weigh',
            'messages_create',
            'overview_read',
            'processes_read',
            'processes_start',
            'search',
            'skills_read',
            'stops_read',
            'task_logs_create',
            'tasks_update',
        ], $names);
        $this->assertLessThan(self::MOST_CHARACTERS, strlen((string) json_encode(array_values($ready))));
    }
}
