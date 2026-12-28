<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use App\Http\Live\LiveGroup;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\HandInReport\HandInReportCommand;
use Domain\Documents\Data\HandInReportData;
use Domain\Documents\Enums\DocumentType;
use Domain\Documents\Events\DocumentWriterEvent;
use Domain\Documents\Http\Pages\ChatReportsPage;
use Domain\Documents\Models\Document;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ReadsLiveEvents;

#[TestSubject(ChatReportsPage::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ChatReportsPageTest extends EngineTestCase
{
    use ReadsLiveEvents;
    use SeedsAccounts;
    use SeedsInbox;

    public function test_the_tab_lists_the_reports_of_the_agents_of_the_chat_and_follows_these_agents_alone(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $other = $this->agentActor();
        $inboxId = $this->openInbox('Read the hooks', [$user, $agent])->id;
        $data = HandInReportData::new('What a hook costs', 'Two queries can go.', 'All of it.');

        foreach ([$agent, $other] as $writer) {
            $this->asActor($writer, fn () => $this->dispatch(new HandInReportCommand($data)));
            $this->asActor($writer, fn () => $this->dispatch(new CreateDocumentCommand($data->document())));
        }

        $address = route('chats.reports', ['inbox' => $inboxId]);
        $report = Document::query()->forType(DocumentType::Report)->writtenBy([$agent->actorId()])->sole();
        $reportAddress = route('chats.documents.show', ['inbox' => $inboxId, 'record' => $report->id]);

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items.items', 1)
            ->where('items.items.0.href', $reportAddress));

        $events = $this->liveEventsOf($address, 'items');
        $eventOf = static fn (string $actorId): string => LiveGroup::listenedNameAt(
            DocumentWriterEvent::class,
            RecordReference::toActor($actorId),
        );

        $this->assertContains($eventOf($agent->actorId()), $events);
        $this->assertNotContains($eventOf($other->actorId()), $events);
    }
}
