<?php

declare(strict_types=1);

namespace Tests\Engine\Records;

use App\Engine\Records\Commands\HandOverRecordsOf\HandOverRecordsOfCommand;
use App\Engine\Records\Exceptions\TransferRefused;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Documents\Commands\DraftDocument\DraftDocumentCommand;
use Domain\Documents\Models\Document;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(HandOverRecordsOfCommand::class)]
final class HandOverRecordsOfTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsDocuments;

    public function test_every_record_of_the_owner_goes_to_the_receiver_and_those_of_others_stay(): void
    {
        [$owner, $other, $receiver] = [$this->agentActor(), $this->agentActor(), $this->agentActor()];

        foreach ([$owner, $owner, $other] as $agent) {
            $this->asActor($agent, fn () => $this->document());
        }

        $this->dispatch(new HandOverRecordsOfCommand('document', $owner->actorId(), $receiver->actorId()));

        $this->assertSame(
            [$receiver->actorId(), $receiver->actorId(), $other->actorId()],
            Document::query()->orderBy('number')->pluck('actor_id')->all(),
        );
    }

    public function test_a_draft_of_the_owner_stays_and_holds_nothing_else_back(): void
    {
        $owner = $this->actor();
        $receiver = $this->agentActor();

        $documentId = $this->asActor($owner, fn (): string => $this->document()->id);
        $draftId = $this->asActor($owner, fn (): string => $this->dispatch(new DraftDocumentCommand())->id);

        $this->dispatch(new HandOverRecordsOfCommand('document', $owner->actorId(), $receiver->actorId()));

        $owners = Document::query()->pluck('actor_id', 'id')->all();

        $this->assertSame($receiver->actorId(), $owners[$documentId]);
        $this->assertSame($owner->actorId(), $owners[$draftId]);
    }

    public function test_an_owner_nobody_is_is_refused_in_words(): void
    {
        $receiver = $this->agentActor();

        $this->expectException(TransferRefused::class);

        $this->dispatch(new HandOverRecordsOfCommand('document', 'nobody', $receiver->actorId()));
    }

    public function test_a_type_nobody_offers_is_refused_in_words(): void
    {
        [$owner, $receiver] = [$this->agentActor(), $this->agentActor()];

        $this->expectException(TransferRefused::class);

        $this->dispatch(new HandOverRecordsOfCommand('spaceship', $owner->actorId(), $receiver->actorId()));
    }
}
