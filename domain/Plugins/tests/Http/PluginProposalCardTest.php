<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Plugins\Http\PluginProposalCard;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\ProposesPlugins;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;

#[RequiresOptionalDomain(ChatDomain::class)]
#[TestSubject(PluginProposalCard::class)]
final class PluginProposalCardTest extends PluginPageTestCase
{
    use ProposesPlugins;

    public function test_the_owner_approves_an_update_on_its_card_which_then_shows_the_decision(): void
    {
        $project = $this->projectWithCheckout();
        $this->switchedOnFor($project, $this->approvedImport($this->owner, '1.0.0', ['project.read']));

        $this->agentIn($project);

        $proposal = $this->proposedImport('2.0.0', ['project.read', 'checks.run']);
        $label = __('plugins.proposal_card.update')." · {$project->name}";

        $page = $this->get("/chats/{$this->chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.card.label', $label)
            ->where('entries.items.0.card.title', "{$proposal->getRelease()->pluginName()} 1.0.0 → 2.0.0")
            ->where('entries.items.0.card.status', RecordCardStatus::Waiting->value)
            ->where('entries.items.0.card.proposal.reason', 'It checks the code.')
            ->where('entries.items.0.card.proposal.rights', [__('plugins.rights.check')])
            ->where('entries.items.0.card.proposal.load', null)
            ->where('dock.items.0.card.proposal.refuse.label', __('plugins.proposal.refuse')));

        $this->post($page->inertiaProps('entries.items.0.card.proposal.approve.href'))->assertSessionHasNoErrors();

        $this->assertSame($proposal->release_id->get(), Plugin::query()->sole()->projectPlugins()->sole()->release_id);

        $this->get("/chats/{$this->chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.card.status', RecordCardStatus::Ended->value)
            ->where('entries.items.0.card.proposal.approve', null)
            ->where('dock.items', []));
    }

    public function test_the_card_of_a_new_plugin_switches_it_on_in_the_folder_of_the_project(): void
    {
        $this->agentIn($this->projectWithCheckout());

        $this->proposedImport('1.0.0');

        $page = $this->get("/chats/{$this->chatId}");

        $this->post($page->inertiaProps('entries.items.0.card.proposal.approve.href'))->assertSessionHasNoErrors();

        $this->assertTrue(Plugin::query()->sole()->projectPlugins()->sole()->isOn());
    }

    public function test_a_new_address_has_a_button_to_load_it_in_place_of_approving(): void
    {
        $this->agentIn($this->projectWithCheckout());

        $this->proposedRepository();

        $this->get("/chats/{$this->chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.card.title', 'git.example/plugins/code-commandments.git')
            ->where('entries.items.0.card.proposal.source', 'git.example/plugins/code-commandments.git · v1.0.0')
            ->where('entries.items.0.card.proposal.notices', [__('plugins.proposal.new_address')])
            ->where('entries.items.0.card.proposal.load.label', __('plugins.proposal.load'))
            ->where('entries.items.0.card.proposal.approve', null));
    }

    public function test_a_release_from_another_address_says_so(): void
    {
        $project = $this->projectWithCheckout();
        $this->switchedOnFor($project, $this->approvedImport($this->owner, '1.0.0', ['project.read']));

        $this->agentIn($project);

        $this->proposedImport('2.0.0');

        $this->get("/chats/{$this->chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.card.proposal.notices', [__('plugins.proposal.other_address')]));
    }

    public function test_a_user_who_is_no_owner_sees_the_card_without_a_button(): void
    {
        $this->agentIn($this->projectWithCheckout());

        $this->proposedImport('1.0.0');

        $member = $this->newActor();

        $this->domain(InboxesApi::class)->addMember($this->chatId, $member->actorId());

        $this->signIn($member);

        $this->get("/chats/{$this->chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.card.proposal.approve', null)
            ->where('entries.items.0.card.proposal.refuse', null));
    }
}
