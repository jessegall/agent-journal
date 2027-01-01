<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Pages;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Commands\RecordUsageLimits\RecordUsageLimitsCommand;
use App\Engine\Drivers\Accounts\Data\RecordUsageLimitsData;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Publishing\Commands\ComparePublication\ComparePublicationCommand;
use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Http\Data\DialogReferenceData;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Enums\AgentStartType;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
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
use Domain\Profiles\Tests\Support\ShipsProfiles;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\OpensRecordMenus;

#[TestSubject(ProfileShowPage::class)]
final class ProfileShowPageTest extends EngineTestCase
{
    use OpensRecordMenus;
    use SeedsAccounts;
    use SeedsAddressRequests;
    use SeedsAssignments;
    use SeedsToolkitImages;
    use ShipsProfiles;

    public function test_the_profile_shows_beside_the_list_to_be_edited_in_place(): void
    {
        $profile = $this->profile();

        $this->get("/profiles/{$profile->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $profile->id)
            ->where('detail.component.path', 'exports/ProfileForm')
            ->where('reader.title', 'Worker')
            ->where('profile.top.name', 'Worker')
            ->where('profile.top.brief', 'Write the code the task asks for.')
            ->where('profile.top.briefHtml', fn (string $html): bool => str_contains($html, 'Write the code'))
            ->where('profile.top.agentsLabel', trans_choice('profiles.profile_page.agents', 0))
            ->where('profileOptions.agentsHref', route('profiles.agents', $profile->id))
            ->where('profile.isEditable', true)
            ->where('profile.resetModels', null)
            ->where('profile.resetSkills', null)
            ->where('profileOptions.updateHref', route('profiles.update', $profile->id))
            ->where('profileImage.value', '')
            ->where('profileImage.options.0.value', '')
            ->where('profileImage.options.0.label', __('profiles.image.base'))
            ->where('profileImage.imagesHref', route('toolkits.images.index'))
            ->where('profile.requirements', [])
            ->where('tab', 'overview')
            ->where('profile.top.description', null)
            ->has('profileAgent.drivers')
            ->etc());
    }

    public function test_an_agent_whose_work_is_over_is_not_counted(): void
    {
        $profile = $this->profile();
        $profiles = $this->domain(ProfilesApi::class);
        [$parent, $child, $inboxId] = $this->assignedFamily();

        foreach ([$parent, $child] as $agent) {
            $profiles->addAgent($profile->id, $agent->actorId());
        }

        $this->asActor($child, fn (): string => $this->write($inboxId, 'The work is done.'));

        $this->get("/profiles/{$profile->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('profile.top.agentsLabel', trans_choice('profiles.profile_page.agents', 1)));
    }

    public function test_the_number_of_agents_is_that_of_the_list_behind_it_with_the_children_apart(): void
    {
        $profile = $this->profile();
        $profiles = $this->domain(ProfilesApi::class);

        foreach ([$this->agentActor(), $this->childActor()] as $agent) {
            $profiles->addAgent($profile->id, $agent->actorId());
        }

        $label = implode(' · ', [
            trans_choice('profiles.profile_page.agents', 1),
            trans_choice('profiles.profile_page.started_agents', 1),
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
            ->where('profileImage.value', $image->id)
            ->where('profileImage.options.0.value', $image->id)
            ->where('profileImage.options.0.label', 'Web tools')
            ->where('profileImage.options.0.state.label', __('toolkits.image_states.not_built'))
            ->etc());

        $this->post(route('profiles.update', $profile->id), ['toolkitImageId' => '']);

        $this->assertTrue($this->domain(ProfilesApi::class)->findOrFailById($profile->id)->toolkitImageId->isEmpty());
    }

    public function test_an_image_beyond_the_first_offered_keeps_its_name_and_others_are_found(): void
    {
        $profile = $this->profile();
        $picked = $this->createImage('Web tools');

        $this->post(route('profiles.update', $profile->id), ['toolkitImageId' => $picked->id]);

        foreach (range(1, 200) as $number) {
            $this->createImage(sprintf('Image %03d', $number));
        }

        $other = $this->createImage('Writer');

        $this->get("/profiles/{$profile->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('profileImage.value', $picked->id)
            ->where('profileImage.options', fn (Collection $options): bool => $options->pluck('label')
                ->contains('Web tools') && $options->pluck('value')->doesntContain($other->id)));

        $this->get("/profiles/{$profile->id}?imageSearch=writ")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('profileImage.search', 'writ')
            ->where('profileImage.options', fn (Collection $options): bool => $options->pluck('value')->all() === [
                $other->id,
                $picked->id,
                '',
            ]));
    }

    public function test_what_the_profile_runs_on_shows_with_what_each_driver_offers(): void
    {
        $profile = $this->profile();

        $this->heldAccount(new ClaudeAccountProvider(), 'Home');

        $isClaude = static fn (array $driver): bool => $driver['value'] === 'claude'
            && new Collection($driver['models'])->pluck('value')->contains('sonnet')
            && $driver['efforts'] !== [];

        $this->get("/profiles/{$profile->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('profileAgent.driver', 'claude')
            ->where('profileAgent.drivers', fn (Collection $drivers): bool => $drivers->contains($isClaude))
            ->etc());
    }

    public function test_the_page_lists_only_the_drivers_the_user_has(): void
    {
        $profile = $this->profile();

        $drivers = function () use ($profile): array {
            // Each request reads the accounts anew.
            $this->app->forgetScopedInstances();

            return array_column($this->get("/profiles/{$profile->id}")->inertiaProps('profileAgent.drivers'), 'value');
        };

        $this->assertSame([], $drivers());

        $this->heldAccount(new ClaudeAccountProvider(), 'Home');

        $this->assertSame(['claude'], $drivers());

        $this->codexAccount('Work');

        $this->assertSame(['claude', 'codex'], $drivers());
    }

    public function test_a_preferred_driver_without_usage_says_so_and_the_other_runs_instead(): void
    {
        $profile = $this->profile();
        $accountId = $this->heldAccount(new ClaudeAccountProvider(), 'Home');

        $this->codexAccount('Work');

        $resetsAt = CarbonImmutable::now()->addDay()->getTimestamp();
        $data = RecordUsageLimitsData::new([UsageLimitData::ofReport(300, 100, $resetsAt)]);

        $this->dispatch(new RecordUsageLimitsCommand($accountId, $data));

        $this->get("/profiles/{$profile->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('profileAgent.drivers.0.runsNow', false)
            ->where('profileAgent.drivers.0.usedUp', fn (string $words): bool => $words !== '')
            ->where('profileAgent.drivers.1.usedUp', null)
            ->where('profileAgent.drivers.1.runsNow', true));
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
                'canStartAgents' => true,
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
            ->where('profile.access.canStartAgents', true)
            ->where('profile.requirements.0.command', 'composer test')
            ->where('profileOptions.choices.tools', fn (Collection $tools): bool => $tools
                ->pluck('label', 'value')->get('web') === 'Web'
                && $tools->pluck('value')->doesntContain('journal'))
            ->where('profileOptions.choices.journalTools', fn (Collection $tools): bool => $tools->pluck('value')
                ->contains('messages_create'))
            ->etc());
    }

    public function test_the_menu_of_the_profile_deletes_it_and_opens_no_dialog_for_a_setting(): void
    {
        $profile = $this->profile();

        $response = $this->get("/profiles/{$profile->id}");
        $items = array_merge(...array_column($this->menuOn($response)['groups'], 'items'));

        $forms = array_column($this->menuOn($response)['forms'], 'url');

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

    public function test_the_profile_offers_duplicate_and_its_agents(): void
    {
        $profile = $this->profile();
        $groups = $this->menuOn($this->get("/profiles/{$profile->id}"))['groups'];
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
            $this->menuOn($this->get("/profiles/{$id}")),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );

        $this->assertStringContainsString($question, $menuOf($profile->id));

        $data = CreateProfileData::new(...[
            ...$this->values(),
            'name' => 'Coordinator',
        ]);

        $this->dispatch(new WriteShippedProfileCommand(Profile::DEFAULT_KEY, $data));

        $shipped = Profile::query()->where('name', 'Coordinator')->sole();

        $this->assertStringNotContainsString('DeleteProfileCommand', $menuOf($shipped->id));
    }

    public function test_a_shipped_profile_shows_no_mark_while_it_stands_as_shipped(): void
    {
        $this->actingOwner();

        $profile = $this->reviewer();

        $this->get("/profiles/{$profile->id}")->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('profile.shipped', null)
            ->where('profile.top.origin.mark', 'built-in')
            ->missing('originals')
            ->reloadOnly('originals', static fn (AssertableInertia $read) => $read->where('originals', [])));
    }

    public function test_a_changed_shipped_profile_offers_its_original_and_a_reset(): void
    {
        $this->actingOwner();

        $profile = $this->reviewer();
        $shipped = strtok($profile->brief, "\n");

        $this->rewrite($profile, 'Mine.');

        $this->get("/profiles/{$profile->id}")->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('profile.shipped.isNewVersion', false)
            ->where('profile.top.origin.mark', 'changed')
            ->has('profile.shipped.reset')
            ->where('profile.shipped.take', null)
            ->where('profile.shipped.keep', null)
            ->missing('originals')
            ->reloadOnly('originals', static fn (AssertableInertia $read) => $read
                ->has('originals', 1)
                ->where('originals.0.part', 'brief')
                ->where('originals.0.hasNewVersion', false)
                ->where('originals.0.take', null)
                ->where('originals.0.mine.0.lines.0.text', 'Mine.')
                ->where('originals.0.mine.0.lines.0.isDifferent', true)
                ->where('originals.0.original.0.lines.0.text', $shipped)));
    }

    public function test_a_new_version_of_a_changed_profile_can_be_taken_or_kept_part_by_part(): void
    {
        $this->actingOwner();

        $profile = $this->reviewer();

        $this->rewrite($profile, 'Mine.');

        $this->ship('Newer.', 'reviewer');

        $this->get("/profiles/{$profile->id}/brief")->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('profile.shipped.isNewVersion', true)
            ->where('profile.shipped.reset', null)
            ->has('profile.shipped.take')
            ->has('profile.shipped.keep')
            ->reloadOnly('originals', static fn (AssertableInertia $read) => $read
                ->where('originals.0.hasNewVersion', true)
                ->has('originals.0.take')
                ->has('originals.0.keep')));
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
    private function childActor(): Actor
    {
        $actor = $this->agentActor();
        $agent = Agent::query()->forActorIds([$actor->actorId()])->sole();

        $this->seedAsCommand(static fn (): bool => $agent->forceFill([
            'start_type' => AgentStartType::Journal,
        ])->save());

        return $actor;
    }

    /**
     * @return ProfileResource
     */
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
            ->has('addressRequests', 1)
            ->where('addressRequests.0.addresses', ['203.0.113.7:22'])
            ->where('addressRequests.0.reason', $request->reason)
            ->where('addressRequests.0.deny.label', __('profiles.address_request.deny')));

        $this->post($page->inertiaProps('addressRequests.0.allow.href'))->assertSessionHasNoErrors();

        $this->get($uri)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('addressRequests', [])
            ->where('profile.access.addresses.0.address', '203.0.113.7'));
    }

    public function test_a_user_who_does_not_manage_the_profile_sees_a_request_without_buttons(): void
    {
        $this->requestedServer();

        $this->actingAs($this->newActor())
            ->get("/profiles/{$this->profileId}")
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('addressRequests', 1)
                ->where('addressRequests.0.allow', null)
                ->where('addressRequests.0.deny', null));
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
