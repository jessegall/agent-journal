<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Mcp\Tools\IndexCommentsTool;
use PhpOption\None;
use PhpOption\Some;

#[ToolTest(IndexCommentsTool::class)]
final class IndexCommentsToolTest extends EngineTestCase
{
    private const string RECORD = 'task:01JAAAAAAAAAAAAAAAAAAAAAAA';

    public function test_the_comments_come_a_page_at_a_time_and_the_replies_filter_narrows_them(): void
    {
        $this->actor();

        $first = $this->dispatch(new CreateCommentCommand(CreateCommentData::from([
            'text' => 'Opening',
            'record' => self::RECORD,
        ]), None::create()));

        $this->dispatch(new CreateCommentCommand(CreateCommentData::from([
            'text' => 'Answer',
            'record' => self::RECORD,
        ]), Some::create($first->id)));

        JournalServer::tool(IndexCommentsTool::class, ['page_size' => 1])
            ->assertSee(['"text":"Answer"', '"total":2'])
            ->assertDontSee('"text":"Opening"');

        JournalServer::tool(IndexCommentsTool::class, ['filter' => 'replies'])
            ->assertSee(['"text":"Answer"', '"total":1']);
    }
}
