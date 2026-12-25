<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Pages;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Publishing\Commands\ComparePublication\ComparePublicationCommand;
use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Commands\UpdateAgentPublication\UpdateAgentPublicationCommand;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Data\UpdateAgentPublicationData;
use App\Http\Data\DialogReferenceData;
use App\Http\Publishing\PublicationReviewDialog;
use Domain\Core\Agents\Enums\SubagentType;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Models\Agent;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Commands\WriteShippedProfile\WriteShippedProfileCommand;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\ProfileRequirementData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Http\Dialogs\ProfilePreviewDialog;
use Domain\Profiles\Http\Dialogs\ProfileReviewDialog;
use Domain\Profiles\Http\Pages\ProfileShowPage;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Profiles\Tests\Support\SeedsAddressRequests;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[PageTest(ProfileShowPage::class)]
final class ProfileShowPageTest extends EngineTestCase
{
    use SeedsAddressRequests;
    use SeedsToolkitImages;

    public function test_the_profile_shows_beside_the_list_to_be_edited_in_place(): void
    {
        $profile = $this->profile();

        $this->get("/profiles/{$profile->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $profile->id)
            ->where('detail.component.path', 'components/reader/ProfileReader')
            ->where('reader.title', 'Worker')
            ->where('profile.top.name', 'Worker')
            ->where('profile.top.brief', 'Write the code the task asks for.')
            ->where('profile.top.meta', "Profile {$profile->number}")
            ->where('profile.top.agentsLabel', trans_choice('profiles.profile_page.agents', 0))
            ->where('profile.top.agentsHref', route('profiles.agents', $profile->id))
            ->where('profile.isEditable', true)
            ->where('profile.updateHref', route('profiles.update', $profile->id))
            ->where('profile.image.value', '')
            ->where('profile.image.options.0.value', '')
            ->where('profile.image.options.0.label', __('profiles.image.base'))
            ->where('profile.image.imagesHref', route('toolkits.images.index'))
            ->where('profile.requirements', [])
            ->etc());
    }

    public function test_the_number_of_agents_is_that_of_the_list_behind_it_with_the_subagents_apart(): void
    {
        $profile = $this->profile();
        $profiles = $this->domain(ProfilesApi::class);

        foreach ([$this->agentActor(), $this->subagentActor()] as $agent) {
            $profiles->addAgent($profile->id, $agent->actorId());
        }

        $label = implode(' · ', [
            trans_choice('profiles.profile_page.agents', 1),
            trans_choice('profiles.profile_page.subagents', 1),
        ]);

        $this->get("/profiles/{$profile->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('profile.top.agentsLabel', $label));

        $this->get("/profiles/{$profile->id}/agents")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1));
    }

    public function test_the_profile_picks_one_of_the_named_images_in_place(): void
    {
        $profile = $this->profile();
        $image = $this->createImage('Web tools', ['search']);

        $this->post(route('profiles.update', $profile->id), ['toolkitImageId' => $image->id]);

        $this->get("/profiles/{$profile->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('profile.image.value', $image->id)
            ->where('profile.image.options.0.value', $image->id)
            ->where('profile.image.options.0.label', 'Web tools')
            ->where('profile.image.options.0.state.label', __('toolkits.image_states.not_built'))
            ->etc());

        $this->post(route('profiles.update', $profile->id), ['toolkitImageId' => '']);

        $this->assertTrue($this->domain(ProfilesApi::class)->findOrFailById($profile->id)->toolkitImageId->isEmpty());
    }

    public function test_what_the_profile_runs_on_shows_with_what_each_driver_offers(): void
    {
        $profile = $this->profile();

        $isClaude = static fn (array $driver): bool => $driver['value'] === 'claude'
            && new Collection($driver['models'])->pluck('value')->contains('sonnet')
            && $driver['efforts'] !== [];

        $this->get("/profiles/{$profile->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('profile.agent.driver', 'claude')
            ->where('profile.agent.model', 'sonnet')
            ->where('profile.agent.drivers', fn (Collection $drivers): bool => $drivers->contains($isClaude))
            ->etc());
    }

    public function test_what_the_profile_allows_shows_with_everything_it_could_allow(): void
    {
        $this->actor();

        $profile = $this->dispatch(new CreateProfileCommand(CreateProfileData::new(
            name: 'Writer',
            driver: new ClaudeAccountProvider(),
            model: 'sonnet',
            brief: 'Write.',
            access: ProfileAccessData::from([
                'tools' => ['read'],
                'folders' => ['docs'],
                'canDispatchSubagents' => true,
            ]),
            requirements: [ProfileRequirementData::from([
                'name' => 'Tests',
                'command' => 'composer test',
            ])],
        )));

        $this->get("/profiles/{$profile->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('profile.access.tools', ['read'])
            ->where('profile.access.folders', ['docs'])
            ->where('profile.access.journalTools', [])
            ->where('profile.access.canDispatchSubagents', true)
            ->where('profile.requirements.0.command', 'composer test')
            ->where('profile.choices.tools', fn (Collection $tools): bool => $tools->pluck('label', 'value')->get('web') === 'Web'
                && $tools->pluck('value')->doesntContain('journal'))
            ->where('profile.choices.journalTools', fn (Collection $tools): bool => $tools->pluck('value')
                ->contains('messages_create'))
            ->etc());
    }

    public function test_the_menu_of_the_profile_deletes_it_and_opens_no_dialog_for_a_setting(): void
    {
        $profile = $this->profile();

        $response = $this->get("/profiles/{$profile->id}");
        $items = array_merge(...array_column($response->inertiaProps('reader.menu.groups'), 'items'));

        $forms = array_column($response->inertiaProps('reader.menu.forms'), 'url');

        $this->assertNotContains(route('profiles.update', $profile->id), $forms);
        $this->assertContains(__('core.frontend.words.delete'), array_column($items, 'label'));
    }

    public function test_the_preview_shows_what_the_first_agent_would_read_without_the_pieces_left_out(): void
    {
        $profile = $this->profile();

        $this->dispatch(
            new UpdateProfileCommand($profile->id, UpdateProfileData::new(excludedInstructions: ['shell'])),
        );

        $forRecord = DialogReferenceData::forRecord(
            ProfilePreviewDialog::class,
            $profile->id,
        );

        $this->assertDialog("/profiles/{$profile->id}", $forRecord, fn (AssertableInertia $dialog) => $dialog
            ->where('dialog.agents', [])
            ->where('dialog.access', __('profiles.preview.template'))
            ->where('dialog.pieces', fn (Collection $pieces): bool => $pieces->pluck('key')->contains('access')
                && $pieces->pluck('key')->doesntContain('shell')
                && $pieces->last()['text'] === 'Write the code the task asks for.'
                && $pieces->pluck('text')->doesntContain(str_contains(?, '{{ agent.name }}'))));
    }

    public function test_the_preview_shows_what_an_agent_of_the_profile_reads(): void
    {
        $profile = $this->profile();
        $agent = $this->agentActor()->actorId();

        $this->domain(ProfilesApi::class)->addAgent($profile->id, $agent);

        $forRecord = DialogReferenceData::forRecord(
            ProfilePreviewDialog::class,
            $profile->id,
        );

        $this->assertDialog("/profiles/{$profile->id}", $forRecord, fn (AssertableInertia $dialog) => $dialog
            ->has('dialog.agents', 1)
            ->where('dialog.agentId', $agent));
    }

    public function test_publish_reaches_only_the_agents_of_the_profile_also_while_they_are_offline(): void
    {
        $profile = $this->profile();
        $actorId = $this->behindActor();

        $this->behindActor();

        $this->domain(ProfilesApi::class)->addAgent($profile->id, $actorId);

        $this->get("/profiles/{$profile->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('pendingAction.label', self::publishLabelFor(trans_choice('core.publishing.review.agents', 1))));

        $forRecord = DialogReferenceData::forRecord(
            ProfileReviewDialog::class,
            $profile->id,
        );

        $this->assertDialog("/profiles/{$profile->id}", $forRecord, fn (AssertableInertia $dialog) => $dialog
            ->has('dialog.agents', 1)
            ->where('dialog.agents.0.actorId', $actorId)
            ->where('dialog.agents.0.note', null));

        $this->dispatch(new MarkActorOfflineCommand($actorId));

        $this->get("/profiles/{$profile->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('pendingAction.label', self::publishLabelFor(trans_choice('core.publishing.review.agents', 1))));
    }

    public function test_an_agent_of_a_hidden_profile_is_counted_apart_and_a_failed_delivery_can_be_tried_again(): void
    {
        $this->actor();

        $actorId = $this->behindActor();

        $this->hiddenProfile('checker', agentActorId: new Some($actorId));

        $this->dispatch(
            new UpdateAgentPublicationCommand($actorId, UpdateAgentPublicationData::new(0, 'The disk is full.')),
        );

        $this->get('/skills')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('pendingAction.label', self::publishLabelFor(__('core.publishing.review.journal_agents'))));

        $this->assertDialog('/skills', DialogReferenceData::to(
            PublicationReviewDialog::class,
        ), fn (AssertableInertia $dialog) => $dialog
            ->where('dialog.agents.0.note', __('core.publishing.review.internal'))
            ->where('dialog.agents.0.failure', 'The disk is full.')
            ->where('dialog.agents.0.retry.label', __('core.frontend.words.try_again')));
    }

    public function test_the_profile_offers_duplicate_and_its_agents(): void
    {
        $profile = $this->profile();
        $groups = $this->get("/profiles/{$profile->id}")->inertiaProps('reader.menu.groups');
        $items = array_merge(...array_column($groups, 'items'));
        $duplicateLabel = __('profiles.actions.duplicate');
        $agentsLabel = __('profiles.actions.show_agents');
        $duplicate = array_find($items, static fn (array $item): bool => $item['label'] === $duplicateLabel);
        $agents = array_find($items, static fn (array $item): bool => $item['label'] === $agentsLabel);

        $this->assertSame(route('profiles.agents', $profile->id), $agents['action']['page']['href']);

        $this->from("/profiles/{$profile->id}")->post($duplicate['action']['page']['href']);

        $this->assertDatabaseHas('profiles', ['name' => __('profiles.duplicate.name', ['name' => 'Worker'])]);
    }

    public function test_only_a_profile_of_a_user_offers_delete_in_its_menu(): void
    {
        $profile = $this->profile();
        $question = __('profiles.actions.delete_question', ['name' => $profile->name]);

        $menuOf = fn (string $id): string => json_encode(
            $this->get("/profiles/{$id}")->inertiaProps('reader.menu'),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );

        $this->assertStringContainsString($question, $menuOf($profile->id));

        $shippedData = CreateProfileData::new(...[
            ...$this->values(),
            'name' => 'Coordinator',
        ]);

        $this->dispatch(new WriteShippedProfileCommand('coordinator', $shippedData));

        $shipped = Profile::query()->where('name', 'Coordinator')->sole();

        $this->assertStringNotContainsString('DeleteProfileCommand', $menuOf($shipped->id));
    }

    public function test_an_unknown_profile_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/profiles/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    /**
     * @return ProfileResource
     */
    /**
     * An agent another agent started.
     */
    #[WritesRecords('a subagent without the run that starts one')]
    private function subagentActor(): Actor
    {
        $actor = $this->agentActor();
        $agent = Agent::query()->forActorIds([$actor->actorId()])->sole();

        $this->seedAsCommand(static fn (): bool => $agent->forceFill([
            'subagent_type' => SubagentType::Journal,
        ])->save());

        return $actor;
    }

    private function profile(): ProfileResource
    {
        $this->actor();

        return $this->dispatch(new CreateProfileCommand(CreateProfileData::new(...$this->values())));
    }

    public function test_a_request_shows_below_the_addresses_with_its_buttons_until_it_is_decided(): void
    {
        Queue::fake([StartWithNotice::class]);

        $request = $this->requestedServer();
        $uri = "/profiles/{$this->profileId}";

        $page = $this->get($uri)->assertInertia(fn (AssertableInertia $page) => $page
            ->has('profile.addressRequests', 1)
            ->where('profile.addressRequests.0.addresses', ['203.0.113.7:22'])
            ->where('profile.addressRequests.0.reason', $request->reason)
            ->where('profile.addressRequests.0.deny.label', __('profiles.address_request.deny')));

        $this->post($page->inertiaProps('profile.addressRequests.0.allow.href'))->assertSessionHasNoErrors();

        $this->get($uri)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('profile.addressRequests', [])
            ->where('profile.access.addresses.0.address', '203.0.113.7'));
    }

    public function test_a_user_who_does_not_manage_the_profile_sees_a_request_without_buttons(): void
    {
        $this->requestedServer();

        $this->actingAs($this->newActor())
            ->get("/profiles/{$this->profileId}")
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('profile.addressRequests', 1)
                ->where('profile.addressRequests.0.allow', null)
                ->where('profile.addressRequests.0.deny', null));
    }

    /**
     * The values of a profile with nothing but what it must have.
     *
     * @return array<string, string>
     */
    private function values(): array
    {
        return [
            'name' => 'Worker',
            'driver' => new ClaudeAccountProvider(),
            'model' => 'sonnet',
            'brief' => 'Write the code the task asks for.',
        ];
    }

    /**
     * The id of an online actor that would get other files than it has in use.
     */
    private function behindActor(): string
    {
        $actorId = $this->agentActor()->actorId();
        $data = CreatePublicationVersionData::new([]);

        $this->dispatch(new RecordActorPresenceCommand($actorId));
        $this->dispatch(new CreatePublicationVersionCommand($actorId, 0, $data));
        $this->dispatch(new ComparePublicationCommand($actorId, 'changed'));

        return $actorId;
    }

    /**
     * The label of the button that publishes to them.
     */
    private static function publishLabelFor(string $who): string
    {
        return __('core.publishing.review.publish', ['who' => $who]);
    }
}
