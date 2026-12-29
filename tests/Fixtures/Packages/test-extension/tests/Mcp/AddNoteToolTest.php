<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\TestExtension\Mcp\Tools\AddNoteTool;
use Domain\TestExtension\Models\Note;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The tool of an extension that writes a note.
 */
#[TestSubject(AddNoteTool::class)]
final class AddNoteToolTest extends EngineTestCase
{
    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => new TestExtensionDomain()->migrations(),
            '--realpath' => true,
        ]);
    }

    public function test_it_writes_the_note(): void
    {
        $this->actor();

        JournalServer::tool(AddNoteTool::class, ['title' => 'Buy milk'])->assertHasNoErrors();

        $this->assertSame('Buy milk', Note::query()->sole()->title);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
