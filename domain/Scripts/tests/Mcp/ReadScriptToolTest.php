<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Mcp\Tools\ReadScriptTool;
use Domain\Scripts\Tests\Support\SeedsScripts;
use Override;
use PhpOption\None;
use Tests\Engine\Fixtures\EchoKeyword;
use Tests\Engine\Fixtures\EchoWordsDomain;

#[Tests(ReadScriptTool::class)]
final class ReadScriptToolTest extends EngineTestCase
{
    use SeedsScripts;

    private const string BROKEN = "ON Journal.Agents.Hooks.PromptSubmitted\n  NOTHING\nEND\n";

    public function test_a_script_is_read_with_its_source_and_the_language(): void
    {
        $this->actor();

        $script = $this->script();

        JournalServer::tool(ReadScriptTool::class, ['script' => $script->id])
            ->assertHasNoErrors()
            ->assertSee([$script->name, '"problems":[]', 'PromptSubmitted']);
    }

    public function test_the_language_names_every_statement_an_enabled_domain_adds(): void
    {
        $this->actor();

        $script = $this->script();
        $echoHelp = new EchoKeyword()->help();
        $echoLine = json_encode("- {$echoHelp}");

        JournalServer::tool(ReadScriptTool::class, ['script' => $script->id])->assertSee(trim((string) $echoLine, '"'));
    }

    public function test_the_problem_in_the_working_copy_is_named_with_its_line(): void
    {
        $this->actor();

        $script = $this->script();

        $this->dispatch(new UpdateScriptCommand($script->id, None::create(), UpdateScriptData::from(['workingCopy' => self::BROKEN])));

        JournalServer::tool(ReadScriptTool::class, ['script' => $script->id])->assertSee('"line":2');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [
            EchoWordsDomain::class,
        ];
    }
}
