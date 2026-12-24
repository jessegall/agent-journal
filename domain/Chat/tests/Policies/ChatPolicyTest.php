<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Policies;

use App\Engine\Actors\Exceptions\ActorMissing;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Str;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ChatPolicy::class)]
final class ChatPolicyTest extends EngineTestCase
{
    public function test_nobody_may_view_or_write_a_missing_chat(): void
    {
        $guest = $this->actor();
        $owner = $this->newActor();
        $owner->is_owner = true;
        $owner->save();

        $policy = $this->app->make(ChatPolicy::class);
        $missing = (string) Str::ulid();

        foreach ([$guest, $owner] as $actor) {
            $this->asActor($actor, function () use ($policy, $missing): void {
                $this->assertFalse($policy->view($missing));
                $this->assertTrue($policy->visibleInbox($missing)->isEmpty());
                $this->assertFalse($policy->write($missing));
                $this->assertFalse($policy->view(''));
                $this->assertFalse($policy->write(''));
            });
        }
    }

    public function test_an_existing_empty_inbox_can_be_viewed(): void
    {
        $this->actor();
        $inbox = $this->domain(InboxesApi::class)->create('Empty');
        $policy = $this->app->make(ChatPolicy::class);

        $this->assertTrue($policy->view($inbox->id));
        $this->assertSame($inbox->id, $policy->visibleInbox($inbox->id)->get()->id);
        $this->assertFalse($policy->write($inbox->id));
    }

    public function test_an_empty_inbox_still_requires_an_acting_viewer(): void
    {
        $inbox = $this->domain(InboxesApi::class)->create('Empty');
        $policy = $this->app->make(ChatPolicy::class);

        $this->expectException(ActorMissing::class);

        $this->current()->withoutActor(fn (): bool => $policy->view($inbox->id));
    }
}
