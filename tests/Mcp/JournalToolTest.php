<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Mcp\JournalTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(JournalTool::class)]
final class JournalToolTest extends EngineTestCase
{
    public function test_a_tool_makes_its_schema_once_however_often_a_call_looks_at_it(): void
    {
        $tool = new class extends JournalTool
        {
            public int $schemasMade = 0;

            #[Override]
            public function schema(JsonSchema $schema): array
            {
                $this->schemasMade++;

                return ['words' => $schema->string()];
            }
        };

        $first = $tool->toArray();

        $this->assertSame($first, $tool->toArray());
        $this->assertSame(1, $tool->schemasMade);
        $this->assertArrayHasKey('words', $first['inputSchema']['properties']);
    }
}
