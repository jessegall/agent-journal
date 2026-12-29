<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Mcp\ToolAnswerReader;
use Domain\Tasks\Mcp\Tools\CreateTaskTool;
use Domain\TestExtension\Mcp\Tools\StartNotesReaderTool;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * What a tool gives back is read from the folder of its domain, also when a package brings that domain.
 */
#[TestSubject(ToolAnswerReader::class)]
final class ToolAnswerReaderTest extends EngineTestCase
{
    public function test_a_tool_of_the_journal_and_one_of_a_package_have_their_answer(): void
    {
        $answers = $this->app->make(ToolAnswerReader::class);

        $ofJournal = $answers->schemaOf($this->app->make(CreateTaskTool::class))->get();
        $ofPackage = $answers->schemaOf($this->app->make(StartNotesReaderTool::class))->get();

        $this->assertArrayHasKey('id', $ofJournal['properties']);
        $this->assertSame('string', $ofPackage['type']);
    }
}
