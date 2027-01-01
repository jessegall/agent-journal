<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Contracts\RequiredGoals;
use Domain\Core\Agents\Dto\RequiredGoalItem;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Documents\Commands\HandInReport\HandInReportCommand;
use Domain\Documents\Commands\ReadDocument\ReadDocumentCommand;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Data\HandInReportData;
use Domain\Documents\Data\ReadDocumentData;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Enums\DocumentScope;
use Domain\Documents\Models\Document;
use Domain\Documents\Support\ReportAnnouncer;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReportAnnouncer::class)]
final class ReportAnnouncerTest extends EngineTestCase
{
    use SeedsAssignments;

    private const string TEXT = "# Found\nTwo queries can go.\n\n# Left\nNothing else.";

    public function test_the_one_who_gave_the_work_owes_the_report_until_every_chapter_was_read(): void
    {
        [$parent, $report] = $this->handedIn();

        $this->readOf($parent, $report, ReadDocumentData::new(DocumentScope::Chapter, chapter: '1'));

        [$duty] = $this->dutiesOf($parent);

        $this->assertStringContainsString($report->id, $duty->howToRead->get());

        $this->readOf($parent, $report, ReadDocumentData::new(DocumentScope::Chapter, chapter: '2'));

        $this->assertSame([], $this->dutiesOf($parent));
    }

    public function test_the_message_read_whole_does_not_end_the_duty_and_one_stop_names_it_once(): void
    {
        [$parent] = $this->handedIn();

        $this->assertSame('', $this->toolRequestOf($parent)->context->getOrElse(''));

        $call = HookCall::ofHookType(HookType::StopRequested);
        $stop = $this->asActor(
            $parent,
            fn (): HookResponse => $this->dispatch(new ListenHookCommand($parent->actorId(), $call)),
        );

        $this->assertCount(1, $this->dutiesOf($parent));
        $this->assertSame(HookDecision::Deny, $stop->decision);
        $this->assertSame(1, substr_count($stop->reason->getOrElse(''), 'documents_read'));
    }

    public function test_a_report_that_changes_after_it_was_read_is_owed_again_and_a_deleted_one_is_not(): void
    {
        [$parent, $report] = $this->handedIn();
        $whole = ReadDocumentData::new(DocumentScope::Whole);

        $this->readOf($parent, $report, $whole);

        $changes = UpdateDocumentData::new(body: self::TEXT."\nAnd one more.");

        $this->dispatch(new UpdateDocumentCommand($report->id, $changes));

        $this->assertCount(1, $this->dutiesOf($parent));

        $this->dispatch(new DeleteDocumentCommand($report->id));

        $this->assertSame([], $this->dutiesOf($parent));
    }

    /**
     * A parent and the report its child agent handed in.
     *
     * @return array{AgentResource, Document}
     */
    private function handedIn(): array
    {
        Queue::fakeExcept([DeliverMessage::class]);

        [$parent, $child, $inboxId] = $this->assignedFamily();
        $data = HandInReportData::new('What a hook costs', 'Two queries can go.', self::TEXT);

        $this->workInRun($child, $inboxId);
        $this->asActor($child, fn () => $this->dispatch(new HandInReportCommand($data)));

        // The parent is quoted the message in a turn about the chat it gave the work in.
        $this->openRun($parent, '7');
        $this->toolRequestOf($parent);

        return [$parent, Document::query()->sole()];
    }

    private function readOf(Actor $reader, Document $report, ReadDocumentData $data): void
    {
        $this->asActor($reader, fn () => $this->dispatch(new ReadDocumentCommand($report->id, $data)));
    }

    /**
     * What the agent owes about messages.
     *
     * @return list<RequiredGoalItem>
     */
    private function dutiesOf(AgentResource $agent): array
    {
        return $this->domain(RequiredGoals::class)->of($agent->actorId());
    }
}
