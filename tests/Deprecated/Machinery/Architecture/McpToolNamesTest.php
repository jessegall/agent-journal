<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use App\Deprecated\Mcp\Support\McpCatalogue;
use App\Deprecated\Mcp\Tools\JournalTool;
use App\Deprecated\Mcp\Tools\ProcessStartTool;
use Illuminate\Support\Str;
use Tests\Architecture\TestCase;
use Tests\Fixtures\Mcp\Names\QuestionPostTool;

final class McpToolNamesTest extends TestCase
{
    public function test_tool_names_use_the_words_of_their_classes(): void
    {
        $catalogue = $this->app->make(McpCatalogue::class);
        $faults = $this->faultsOf($catalogue, $catalogue->toolClasses());

        $this->assertSame([], $faults, implode("\n", $faults));
    }

    public function test_the_name_rule_finds_a_mismatched_action_and_accepts_either_word_order(): void
    {
        $catalogue = $this->app->make(McpCatalogue::class);
        $faults = $this->faultsOf($catalogue, [QuestionPostTool::class, ProcessStartTool::class]);

        $this->assertCount(1, $faults);
        $this->assertStringContainsString('questions_ask', $faults[0]);
    }

    /**
     * @param  list<class-string<JournalTool>>  $tools
     * @return list<string>
     */
    private function faultsOf(McpCatalogue $catalogue, array $tools): array
    {
        $faults = [];

        foreach ($tools as $tool) {
            $name = $catalogue->toolName($tool);
            $class = Str::beforeLast(class_basename($tool), 'Tool');
            $className = Str::snake($class);

            if ($this->wordsOf($name) !== $this->wordsOf($className)) {
                $faults[] = "{$tool} publishes {$name}";
            }
        }

        return $faults;
    }

    /** @return list<string> */
    private function wordsOf(string $name): array
    {
        $words = array_diff(explode('_', $name), ['on']);
        $singular = array_values(array_map(Str::singular(...), $words));
        sort($singular);

        return $singular;
    }
}
