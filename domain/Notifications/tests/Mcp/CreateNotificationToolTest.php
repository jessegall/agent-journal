<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Notifications\Mcp\Tools\CreateNotificationTool;

#[Tests(CreateNotificationTool::class)]
final class CreateNotificationToolTest extends EngineTestCase
{
    public function test_a_notification_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateNotificationTool::class, ['title' => 'Task 12 is done', 'text' => 'The worker finished it.', 'recipient' => '01JAAAAAAAAAAAAAAAAAAAAAAA'])->assertHasNoErrors();

        $this->assertDatabaseHas('notifications', ['title' => 'Task 12 is done']);
    }
}
