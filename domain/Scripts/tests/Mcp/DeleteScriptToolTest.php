<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Scripts\Mcp\Tools\DeleteScriptTool;
use Domain\Scripts\Tests\Support\SeedsOwnScripts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteScriptTool::class)]
final class DeleteScriptToolTest extends EngineTestCase
{
    use SeedsOwnScripts;

    public function test_the_script_goes(): void
    {
        $script = $this->script();

        JournalServer::tool(DeleteScriptTool::class, ['script' => $script->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('scripts', ['id' => $script->id]);
    }
}
