<?php

declare(strict_types=1);

namespace Tests\Engine\Records;

use App\Engine\Records\Commands\HandOverRecord\HandOverRecordCommand;
use App\Engine\Records\Models\RecordShare;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Documents\Models\Document;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(HandOverRecordCommand::class)]
final class HandOverRecordTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsDocuments;

    public function test_the_receiver_gets_the_record_and_nobody_else_finds_it(): void
    {
        [$owner, $receiver] = [$this->agentActor(), $this->agentActor()];
        $document = $this->asActor($owner, fn () => $this->document());

        $this->dispatch(new HandOverRecordCommand("document:{$document->id}", $receiver->actorId()));

        $this->assertSame($receiver->actorId(), Document::query()->sole()->actor_id);
        $this->assertSame(0, RecordShare::query()->count());
    }

    public function test_who_had_the_record_still_finds_it_when_it_stays_shared(): void
    {
        [$owner, $receiver] = [$this->agentActor(), $this->agentActor()];
        $document = $this->asActor($owner, fn () => $this->document());

        $this->dispatch(new HandOverRecordCommand("document:{$document->id}", $receiver->actorId(), staysShared: true));

        $this->assertSame($receiver->actorId(), Document::query()->sole()->actor_id);
        $this->assertSame($owner->actorId(), RecordShare::query()->sole()->audience()->id);
    }
}
