<?php

declare(strict_types=1);

namespace Tests\Engine\Records;

use App\Engine\Records\Commands\EndRecordShare\EndRecordShareCommand;
use App\Engine\Records\Commands\ShareRecord\ShareRecordCommand;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Exceptions\ShareRefused;
use App\Engine\Records\Models\RecordShare;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EndRecordShareCommand::class)]
final class EndRecordShareTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsDocuments;

    public function test_the_share_with_that_audience_ends_and_the_others_stay(): void
    {
        $this->actor();

        $record = "document:{$this->document()->id}";
        $kept = Audience::ofActor($this->agentActor()->actorId());
        $ended = Audience::ofActor($this->agentActor()->actorId());

        foreach ([$kept, $ended] as $audience) {
            $this->dispatch(new ShareRecordCommand($record, $audience));
        }

        $this->dispatch(new EndRecordShareCommand($record, $ended));

        $this->assertSame($kept->toText(), RecordShare::query()->sole()->audience()->toText());
    }

    public function test_an_agent_ends_no_share_of_a_document_of_another(): void
    {
        $this->actor();

        [$owner, $reader] = [$this->agentActor(), $this->agentActor()];
        $record = $this->asActor($owner, fn (): string => "document:{$this->document()->id}");
        $audience = Audience::ofActor($reader->actorId());

        $this->asActor($owner, fn () => $this->dispatch(new ShareRecordCommand($record, $audience)));

        $this->assertThrows(
            fn () => $this->asActor($reader, fn () => $this->dispatch(new EndRecordShareCommand($record, $audience))),
            ShareRefused::class,
        );
        $this->assertSame(1, RecordShare::query()->count());
    }
}
