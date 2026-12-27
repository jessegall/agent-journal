<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Mcp\Tools\CreateTaskTool;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateTaskTool::class)]
final class CreateTaskToolTest extends EngineTestCase
{
    use SeedsInbox;

    private const string TITLE = 'Fix the socket';

    public function test_a_task_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateTaskTool::class, [
            'title' => self::TITLE,
            'brief' => 'It drops.',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('tasks', [
            'title' => self::TITLE,
            'status' => 'open',
        ]);
    }
}
