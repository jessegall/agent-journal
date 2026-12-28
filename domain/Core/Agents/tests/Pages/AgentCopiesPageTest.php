<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Pages;

use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Live\LiveGroup;
use Domain\Core\Agents\Commands\CleanUpFreeAgents\CleanUpFreeAgentsCommand;
use Domain\Core\Agents\Commands\RecordCopySize\RecordCopySizeCommand;
use Domain\Core\Agents\Events\AgentCopySizeChanged;
use Domain\Core\Agents\Http\Menus\StartedAgentMenu;
use Domain\Core\Agents\Http\Pages\AgentCopiesPage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ReadsLiveEvents;

#[TestSubject(AgentCopiesPage::class)]
final class AgentCopiesPageTest extends EngineTestCase
{
    use ReadsLiveEvents;
    use SeedsAccounts;

    public function test_the_copies_show_with_their_room_the_largest_first_and_go_with_one_press(): void
    {
        $this->actingOwner();

        $accountId = $this->codexAccount('Agents');
        $small = $this->agentOn($accountId);
        $large = $this->agentOn($accountId);

        $this->agentOn($accountId);

        $this->dispatch(new RecordCopySizeCommand($small->id, new Some(1024 ** 3)));
        $this->dispatch(new RecordCopySizeCommand($large->id, new Some(2 * 1024 ** 3)));

        $address = ReaderActionAddress::withoutRecord(CleanUpFreeAgentsCommand::class, [
            'notice' => __('agents.pages.copies.cleaning_up'),
        ]);

        $this->get(route('agents.copies'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->has('results.items', 2)
            ->where('results.items.0.key', $large->id)
            ->where('results.items.0.line', static fn (string $line): bool => str_starts_with($line, '2 GB · '))
            ->where('results.items.0.contextMenu.mark', StartedAgentMenu::KEY.'/'.$large->id)
            ->where('frame.note', __('agents.pages.copies.total', ['size' => '3 GB']))
            ->where('pendingAction.href', $address));
    }

    public function test_the_copies_are_read_again_for_a_new_size_and_not_for_a_message_to_a_child(): void
    {
        $this->actingOwner();

        $events = $this->liveEventsOf(route('agents.copies'), 'results');

        $this->assertContains('AgentCopyEvent', $events);
        $this->assertContains('AgentChangeEvent', $events);
        $this->assertNotContains('AgentEvent', $events);
        $sent = LiveGroup::broadcastNamesOf(new AgentCopySizeChanged('agent', 'actor', 1));

        $this->assertContains('AgentCopyEvent', $sent);
    }

    public function test_without_copies_there_is_nothing_to_clean_up(): void
    {
        $this->actor();

        $this->get(route('agents.copies'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('results.items', 0)
            ->where('frame.note', null)
            ->where('pendingAction', null));
    }
}
