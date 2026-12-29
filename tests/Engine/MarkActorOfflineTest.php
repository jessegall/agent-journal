<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Records\Exceptions\RecordMissing;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MarkActorOfflineCommand::class)]
final class MarkActorOfflineTest extends EngineTestCase
{
    public function test_an_online_actor_goes_offline_at_once(): void
    {
        $actorId = $this->actor()->actorId();

        $this->dispatch(new RecordActorPresenceCommand($actorId));
        $this->dispatch(new MarkActorOfflineCommand($actorId));

        $this->assertDatabaseHas('actor_presences', [
            'actor_id' => $actorId,
            'is_online' => false,
        ]);
    }

    public function test_an_id_of_nobody_is_refused(): void
    {
        $this->expectException(RecordMissing::class);

        $this->dispatch(new MarkActorOfflineCommand('nobody'));
    }

    public function test_an_actor_that_never_gave_a_sign_gets_no_presence(): void
    {
        $actorId = $this->actor()->actorId();

        $this->dispatch(new MarkActorOfflineCommand($actorId));

        $this->assertDatabaseMissing('actor_presences', ['actor_id' => $actorId]);
    }
}
