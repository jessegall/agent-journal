<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Pages;

use App\Drivers\Claude\ClaudeAccountProvider;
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
use App\Http\Support\SafeMarkdown;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Http\Dialogs\ProfilePreviewDialog;
use Domain\Profiles\Http\Dialogs\ProfileReviewDialog;
use Domain\Profiles\Http\Pages\ProfileShowPage;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(ProfileShowPage::class)]
final class ProfileShowPageTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_the_profile_shows_beside_the_list(): void
    {
        $profile = $this->profile();

        $this->get("/profiles/{$profile->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $profile->id)
            ->where('frame.slotComponent.path', 'components/reader/PanelRecordReader')
            ->where('reader.meta', "Profile {$profile->number}")
            ->where('reader.title', 'Worker')
            ->where('reader.fields.0.value', $profile->driver->label())
            ->where('reader.bodyHtml', SafeMarkdown::htmlOf('Write the code the task asks for.'))
            ->where('reader.menu.forms.0.fields.0.value', 'Worker'));
    }

    public function test_what_the_profile_allows_shows_and_fills_its_form(): void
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
            ]),
        )));

        $this->get("/profiles/{$profile->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.fields.3.value', 'Reading')
            ->where('reader.fields.5.value', 'docs')
            ->where('reader.menu.forms.0.fields.5.chosen', ['read'])
            ->where('reader.menu.forms.0.fields.7.value', 'docs')
            ->where('reader.menu.forms.0.fields.8.type', 'toggle')
            ->where('reader.menu.forms.0.fields.8.value', '0')
            ->where('reader.menu.forms.0.fields.9.parentName', 'canDispatchSubagents')
            ->etc());
    }

    public function test_the_form_names_each_piece_a_profile_leaves_out_by_its_title(): void
    {
        $profile = $this->profile();

        $isShell = static fn (array $option): bool => $option['value'] === 'shell' && $option['label'] === 'Shell';

        $isSwitches = static fn (array $field): bool => $field['name'] === 'excludedInstructions'
            && new Collection($field['options'])->contains($isShell);

        $this->get("/profiles/{$profile->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.menu.forms.0.fields', fn (Collection $fields): bool => $fields->contains($isSwitches)));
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
            ->where('pendingAction.label', trans_choice('core.publishing.review.publish', 1, ['count' => 1])));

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
            ->where('pendingAction.label', trans_choice('core.publishing.review.publish', 1, ['count' => 1])));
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
            ->where('pendingAction.label', trans_choice('core.publishing.review.publish', 0, ['count' => 0])));

        $this->assertDialog('/skills', DialogReferenceData::to(
            PublicationReviewDialog::class,
        ), fn (AssertableInertia $dialog) => $dialog
            ->where('dialog.agents.0.note', __('core.publishing.review.internal'))
            ->where('dialog.agents.0.failure', 'The disk is full.')
            ->where('dialog.agents.0.retry.label', __('core.publishing.review.retry')));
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

    public function test_an_unknown_profile_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/profiles/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    /**
     * @return ProfileResource
     */
    private function profile(): ProfileResource
    {
        $this->actor();

        return $this->dispatch(new CreateProfileCommand(CreateProfileData::new(...$this->values())));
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
}
