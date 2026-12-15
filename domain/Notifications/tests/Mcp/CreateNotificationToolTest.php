<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Notifications\Mcp\Tools\CreateNotificationTool;

#[ToolTest(CreateNotificationTool::class)]
final class CreateNotificationToolTest extends EngineTestCase
{
    private const string SAMPLE_TASK_12_IS = 'Task 12 is done';

    public function test_a_notification_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateNotificationTool::class, [
            'title' => self::SAMPLE_TASK_12_IS,
            'text' => 'The worker finished it.',
            'recipient' => '01JAAAAAAAAAAAAAAAAAAAAAAA',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('notifications', ['title' => self::SAMPLE_TASK_12_IS]);
    }
}
