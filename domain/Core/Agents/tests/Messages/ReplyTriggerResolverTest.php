<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Messages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\Attributes\TimeLimit;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Inboxes\Contracts\InboxesApi;

#[Tests(ReplyTriggerResolver::class)]
final class ReplyTriggerResolverTest extends EngineTestCase
{
    #[TimeLimit(seconds: 10, reason: 'It fills 51 inboxes, one more than a page of waiting messages holds.')]
    public function test_the_first_message_of_every_inbox_is_found_also_beyond_one_page(): void
    {
        $user = $this->actor();
        $reader = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $messageIds = [];

        foreach (range(1, 51) as $ordinal) {
            $inbox = $inboxes->create("Talk {$ordinal}", $user, $reader);

            $messageIds[] = $inboxes->send($inbox->id, 'Hello')->id;
        }

        $triggers = $this->app->make(ReplyTriggerResolver::class)->triggersFor($reader);

        $this->assertEqualsCanonicalizing($messageIds, array_column($triggers, 'id'));
    }
}
