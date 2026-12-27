<?php

declare(strict_types=1);

namespace Tests\Integrations;

use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypeRegistry;
use App\Http\Support\RecordNumberWriter;
use App\Mcp\JournalServer;
use Domain\Automation\Tests\Support\AutomatesChats;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Integrations\Commands\AcceptIntegrationProposal\AcceptIntegrationProposalCommand;
use Domain\Integrations\Commands\SetChatAccount\SetChatAccountCommand;
use Domain\Integrations\Data\ActionChoiceData;
use Domain\Integrations\Data\SetChatAccountData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Enums\IntegrationReach;
use Domain\Integrations\Mcp\Tools\ReadIntegrationProposalTool;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Integrations\Tests\Support\SeedsProposedChanges;
use Illuminate\Database\Migrations\Migration;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DescribedService::class)]
final class RenamedIntegrationTest extends EngineTestCase
{
    use AutomatesChats;
    use SeedsIntegrations;
    use SeedsProposedChanges;

    public function test_an_integration_named_before_the_migration_still_opens_from_a_message_an_automation_and_a_proposal(): void
    {
        $proposal = $this->approvedChange();
        $reference = "integration:{$this->account->id}";
        $words = "Look at {$reference}";

        $this->domain(InboxesApi::class)->send($this->chatId, $words);

        $this->saying($words, $this->chatId);

        $this->migration()->down();
        $this->migration()->up();

        $this->runWhatIsDue();

        $messages = $this->domain(InboxesApi::class)->findMessages(MessageFilters::inInbox($this->chatId)->last(10));
        $sent = $messages->filter(static fn (MessageContract $message): bool => $message->body === $words);
        $shown = $this->app->make(RecordNumberWriter::class)->textOf($words);
        $opened = $this->app->make(RecordTypeRegistry::class)->findRecords([RecordReference::fromText($reference)]);

        $this->assertCount(2, $sent);
        $this->assertSame("Look at integration {$this->account->number}", $shown);
        $this->assertCount(1, $opened);
        $this->assertTrue($opened[0]->is($this->account));

        $this->asActor($this->agent, fn () => JournalServer::tool(ReadIntegrationProposalTool::class, [
            'proposal' => $proposal->id,
        ])->assertSee("\"integration\":\"{$this->account->id}\""));

        $this->get(route('integrations.show', $this->account->id))
            ->assertOk()
            ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page->where('overview.versionCount', 2));
    }

    /**
     * The weather service an agent proposed for one chat and then changed, which allows everything there; gives back the
     * change.
     */
    private function approvedChange(): IntegrationProposal
    {
        $this->account = $this->approvedIntegration(IntegrationReach::OneChat);

        $this->proposeChange()->assertHasNoErrors();

        $change = IntegrationProposal::query()->waiting()->sole();
        $service = $this->changeDraft($change)->toService('Weather', ActionChoiceData::from(['isAll' => true]));

        $this->dispatch(new AcceptIntegrationProposalCommand($change->id, $service));

        $this->dispatch(new SetChatAccountCommand($this->account->id, SetChatAccountData::new($this->chatId, ChatAccountAccess::AtOnce)));

        return $change->fresh();
    }

    /**
     * The migration that gives described services a table.
     */
    private function migration(): Migration
    {
        return require base_path(
            'domain/Integrations/database/migrations/2027_01_17_120000_create_described_services_table.php',
        );
    }
}
