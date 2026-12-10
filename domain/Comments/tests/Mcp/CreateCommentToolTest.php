<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Comments\Mcp\Tools\CreateCommentTool;

#[Tests(CreateCommentTool::class)]
final class CreateCommentToolTest extends EngineTestCase
{
    public function test_a_comment_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateCommentTool::class, ['text' => 'This needs a test.', 'record' => 'task:01JAAAAAAAAAAAAAAAAAAAAAAA'])->assertHasNoErrors();

        $this->assertDatabaseHas('comments', ['text' => 'This needs a test.']);
    }
}
