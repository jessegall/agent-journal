<?php

declare(strict_types=1);

namespace Tests\Engine\Records;

use App\Engine\Records\Commands\ShareRecord\ShareRecordCommand;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Exceptions\ShareRefused;
use App\Engine\Records\Models\RecordShare;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShareRecordCommand::class)]
final class ShareRecordTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsDocuments;

    public function test_an_agent_shares_its_own_document_and_none_of_another_agent(): void
    {
        $this->actor();

        [$owner, $reader] = [$this->agentActor(), $this->agentActor()];
        $record = $this->asActor($owner, fn (): string => "document:{$this->document()->id}");
        $audience = Audience::ofActor($reader->actorId());

        $this->assertThrows(
            fn () => $this->asActor($reader, fn () => $this->dispatch(new ShareRecordCommand($record, $audience))),
            ShareRefused::class,
        );
        $this->assertSame(0, RecordShare::query()->count());

        $this->asActor($owner, fn () => $this->dispatch(new ShareRecordCommand($record, $audience)));

        $this->assertSame($audience->toText(), RecordShare::query()->sole()->audience()->toText());
    }
}
