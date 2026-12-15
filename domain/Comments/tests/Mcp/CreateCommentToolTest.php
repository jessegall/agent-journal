<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Comments\Mcp\Tools\CreateCommentTool;

#[ToolTest(CreateCommentTool::class)]
final class CreateCommentToolTest extends EngineTestCase
{
    private const string SAMPLE_CURRENT_NEEDS_A = 'This needs a test.';

    public function test_a_comment_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateCommentTool::class, [
            'text' => self::SAMPLE_CURRENT_NEEDS_A,
            'record' => 'task:01JAAAAAAAAAAAAAAAAAAAAAAA',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('comments', ['text' => self::SAMPLE_CURRENT_NEEDS_A]);
    }
}
