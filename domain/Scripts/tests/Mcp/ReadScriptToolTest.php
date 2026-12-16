<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Scripts\Mcp\Tools\ReadScriptTool;
use Domain\Scripts\Tests\Support\SeedsScripts;
use Override;
use Tests\Engine\Fixtures\EchoKeyword;
use Tests\Engine\Fixtures\EchoWordsDomain;

#[ToolTest(ReadScriptTool::class)]
final class ReadScriptToolTest extends EngineTestCase
{
    use SeedsScripts;

    /**
     * The broken.
     */
    private const string BROKEN = "ON Journal.Agents.Hooks.PromptSubmitted AS hook\n  NOTHING\nEND\n";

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
        $echoWords = EchoKeyword::words();
        $echoLine = json_encode("- {$echoWords}: {$echoHelp}");

        JournalServer::tool(ReadScriptTool::class, ['script' => $script->id])->assertSee(trim((string) $echoLine, '"'));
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
