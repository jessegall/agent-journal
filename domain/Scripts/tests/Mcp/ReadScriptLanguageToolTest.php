<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Mcp\Tools\ReadScriptLanguageTool;
use Domain\Scripts\Tests\Fixtures\EchoKeyword;
use Domain\Scripts\Tests\Fixtures\EchoWordsDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadScriptLanguageTool::class)]
final class ReadScriptLanguageToolTest extends EngineTestCase
{
    public function test_an_agent_without_a_script_reads_the_commands_with_their_values(): void
    {
        $this->actor();

        JournalServer::tool(ReadScriptLanguageTool::class)
            ->assertHasNoErrors()
            ->assertSee(['Journal.Inboxes.Commands.CreateMessage', 'inboxId', 'body']);
    }

    public function test_the_language_names_every_statement_an_enabled_domain_adds(): void
    {
        $this->actor();

        JournalServer::tool(ReadScriptLanguageTool::class)->assertSee([
            Keyword::of(EchoKeyword::class)->words,
            new EchoKeyword()->help(),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [EchoWordsDomain::class];
    }
}
