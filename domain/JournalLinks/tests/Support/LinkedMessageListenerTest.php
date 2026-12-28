<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use App\Engine\Options\Option;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\JournalLinks\Support\LinkedMessageListener;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(LinkedMessageListener::class)]
final class LinkedMessageListenerTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsInbox;
    use SeedsJournalLinks;

    public function test_messages_of_a_chat_that_is_not_shared_bring_no_work_and_are_asked_about_once(): void
    {
        $user = $this->actor();
        $sharedId = $this->hostLink($user)->inbox_id->get();
        $ownId = $this->openInbox('Work', [$user])->id;

        $listener = $this->app->make(LinkedMessageListener::class);
        $jobFor = static fn (string $inboxId, string $messageId): Option => $listener->jobFor(
            new MessageRead($inboxId, $messageId, $user->actorId(), isShown: true, isCounted: true),
        );

        $queries = $this->queriesOn('journal_links', function () use ($jobFor, $ownId): void {
            foreach (['first', 'second', 'third'] as $messageId) {
                $this->assertTrue($jobFor($ownId, $messageId)->isEmpty());
            }
        });

        $this->assertLessThanOrEqual(2, count($queries));
        $this->assertTrue($jobFor($sharedId, 'fourth')->isDefined());
    }
}
