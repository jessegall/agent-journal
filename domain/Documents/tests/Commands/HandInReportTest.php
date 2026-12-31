<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Documents\Commands\HandInReport\HandInReportCommand;
use Domain\Documents\Data\HandInReportData;
use Domain\Documents\Enums\DocumentType;
use Domain\Documents\Models\Document;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(HandInReportCommand::class)]
final class HandInReportTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_a_report_answers_the_work_with_one_line_and_stands_in_no_list_of_documents(): void
    {
        Queue::fakeExcept([DeliverMessage::class]);

        [, $child, $inboxId, $briefId] = $this->assignedFamily();
        $text = str_repeat("A long finding.\n", 2000);
        $data = HandInReportData::new('What a hook costs', 'Two queries can go.', $text);

        $this->workInRun($child, $inboxId);
        $this->asActor($child, fn () => $this->dispatch(new HandInReportCommand($data)));

        $report = Document::query()->forType(DocumentType::Report)->sole();
        $filters = MessageFilters::inInbox($inboxId)->writtenBy($child);
        $line = $this->domain(InboxesApi::class)->findMessages($filters)->sole();

        $this->assertStringContainsString("document:{$report->id}", $line->body);
        $this->assertStringContainsString('Two queries can go.', $line->body);
        $this->assertStringNotContainsString('A long finding.', $line->body);
        $this->assertDatabaseHas('messages', ['id' => $line->id, 'replies_to_message_id' => $briefId]);
        $this->assertSame(0, Document::query()->forType(DocumentType::Document)->count());
    }

    public function test_a_design_handed_in_is_a_document_and_is_named_in_the_chat(): void
    {
        Queue::fakeExcept([DeliverMessage::class]);

        [, $child, $inboxId] = $this->assignedFamily();
        $data = HandInReportData::new('A chart', 'Four kinds.', 'All of it.', DocumentType::Document);

        $this->workInRun($child, $inboxId);
        $this->asActor($child, fn () => $this->dispatch(new HandInReportCommand($data)));

        $this->assertSame(1, Document::query()->forType(DocumentType::Document)->count());
        $this->assertDatabaseHas('messages', ['inbox_id' => $inboxId, 'actor_id' => $child->actorId()]);
    }

    public function test_a_report_handed_in_outside_a_chat_is_kept_and_sends_nothing(): void
    {
        $data = HandInReportData::new('What a hook costs', 'Two queries can go.', 'All of it.');

        $this->asActor($this->agentActor(), fn () => $this->dispatch(new HandInReportCommand($data)));

        $this->assertSame(1, Document::query()->forType(DocumentType::Report)->count());
        $this->assertDatabaseCount('messages', 0);
    }
}
