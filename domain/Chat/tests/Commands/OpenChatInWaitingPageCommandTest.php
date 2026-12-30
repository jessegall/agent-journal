<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use Carbon\CarbonImmutable;
use Domain\Chat\Broadcasts\WaitingPageChatShown;
use Domain\Chat\Commands\OpenChatInWaitingPage\OpenChatInWaitingPageCommand;
use Domain\Chat\Support\WaitingChatPages;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OpenChatInWaitingPageCommand::class)]
final class OpenChatInWaitingPageCommandTest extends EngineTestCase
{
    use SeedsInbox;

    #[TestWith(['atlas', true, 1])]
    #[TestWith([WaitingChatPages::NEW_PROJECT, true, 0])]
    #[TestWith(['another', false, 0])]
    public function test_a_page_shows_the_chat_when_it_waits_for_its_project_or_a_new_one(
        string $waitedFor,
        bool $isShown,
        int $sent,
    ): void {
        Event::fake([WaitingPageChatShown::class]);

        $this->app->make(WaitingChatPages::class)->add('viewer', $waitedFor, CarbonImmutable::now()->addMinute());
        $inbox = $this->openInbox('Team');

        $this->assertSame($isShown, $this->dispatch(new OpenChatInWaitingPageCommand('viewer', 'atlas', $inbox->id)));

        Event::assertDispatchedTimes(WaitingPageChatShown::class, $sent);
    }
}
