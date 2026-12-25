<?php

declare(strict_types=1);

namespace Tests\Engine\Records;

use App\Engine\Records\Commands\HandOverRecordsOf\HandOverRecordsOfCommand;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Documents\Models\Document;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(HandOverRecordsOfCommand::class)]
final class HandOverRecordsOfTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsDocuments;

    public function test_every_record_of_the_owner_goes_to_the_receiver_and_those_of_others_stay(): void
    {
        [$owner, $other, $receiver] = [$this->agentActor(), $this->agentActor(), $this->agentActor()];

        foreach ([$owner, $owner, $other] as $maker) {
            $this->asActor($maker, fn () => $this->document());
        }

        $this->dispatch(new HandOverRecordsOfCommand('document', $owner->actorId(), $receiver->actorId()));

        $this->assertSame(
            [$receiver->actorId(), $receiver->actorId(), $other->actorId()],
            Document::query()->orderBy('number')->pluck('actor_id')->all(),
        );
    }
}
