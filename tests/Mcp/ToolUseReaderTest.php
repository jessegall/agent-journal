<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\ToolUseReader;
use App\Engine\Options\Some;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolUseReader::class)]
final class ToolUseReaderTest extends EngineTestCase
{
    public function test_a_tool_that_writes_on_a_machine_counts_as_writing_its_file(): void
    {
        $call = $this->read('mcp__journal__folder_write', ['file_path' => 'src/a.txt']);

        $this->assertSame(ToolType::Write, $call->toolType);
        $this->assertSame(['src/a.txt'], $call->targetFiles);
    }

    public function test_a_tool_of_the_journal_alone_stays_one(): void
    {
        $this->assertSame(ToolType::Journal, $this->read('mcp__journal__tasks_create', [])->toolType);
        $this->assertSame(ToolType::Journal, $this->read('mcp__journal__unknown', [])->toolType);
    }

    /**
     * The call of the journal tool as it is read.
     *
     * @param  string  $name
     * @param  array<string, string>  $input
     * @return HookCall
     */
    private function read(string $name, array $input): HookCall
    {
        $call = new HookCall('PreToolUse', ['tool_input' => $input], ToolType::Journal, toolName: new Some($name));

        return $this->app->make(ToolUseReader::class)->withToolUse($call);
    }
}
