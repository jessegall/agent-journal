<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Notifications\Mcp\Tools\CreateNotificationTool;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateNotificationTool::class)]
final class CreateNotificationToolTest extends EngineTestCase
{
    private const string TITLE = 'Task 12 is done';

    public function test_a_notification_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateNotificationTool::class, [
            'title' => self::TITLE,
            'text' => 'The worker finished it.',
            'recipient' => '01JAAAAAAAAAAAAAAAAAAAAAAA',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('notifications', ['title' => self::TITLE]);
    }
}
