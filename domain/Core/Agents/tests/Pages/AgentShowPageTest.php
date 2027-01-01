<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Pages;

use App\Drivers\Claude;
use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\Enums\ImageResumeBlock;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Presence\PresenceReader;
use App\Engine\Projects\Models\ScratchVolume;
use App\Engine\Projects\ScratchVolumeResolver;
use App\Engine\Publishing\AgentFileInstaller;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\AgentFilesDialog;
use Domain\Comments\Http\CommentForm;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\RecordTurnDelivery\RecordTurnDeliveryCommand;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\Http\Pages\AgentShowPage;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Testing\Fluent\AssertableJson;
use Inertia\Testing\AssertableInertia;
use Tests\Drivers\SeenDocker;
use Tests\Drivers\SeenFileSource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\OpensRecordMenus;

#[TestSubject(AgentShowPage::class)]
final class AgentShowPageTest extends EngineTestCase
{
    use OpensRecordMenus;
    use RecordsNativeChildren;
    use SeedsAccounts;
    use SeedsAssignments;
    use SeedsInbox;

    public function test_the_agent_shows_beside_the_list(): void
    {
        $actor = $this->actor();

        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $this->get("/agents/{$agent->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $agent->id)
            ->where('detail.component.path', 'components/reader/PanelRecordReader')
            ->missing('panel.openKey')
            ->where('reader.meta', __('agents.from_agent.with_meta', ['number' => $agent->number]))
            ->where('reader.title', 'Ada')
            ->where('reader.icon', 'agents')
            ->has('recordSettings', 4)
            ->where('recordSettings.3.isSwitch', true)
            ->where('recordSettings.3.title', __('agents.switches.starts'))
            ->where('recordSettings.3.choices.0.isCurrent', true)
            ->where('recordSettings.2.isSwitch', true)
            ->where('recordSettings.2.title', __('agents.reader.takes_tasks'))
            ->where('recordSettings.2.choices.0.isCurrent', true)
            ->where('recordSettings.0.title', __('agents.reader_model'))
            ->where(
                'recordSettings.0.choices',
                fn (Collection $choices): bool => $choices->where('isCurrent', true)->count() === 1,
            )
            ->where('recordSettings.1.title', __('agents.reader_effort'))
            ->where('recordSettings.1.choices', fn (
                Collection $choices,
            ): bool => $choices->firstWhere('isCurrent', true)['label'] === Claude\Effort::Low->label()
                && $choices->doesntContain('label', Claude\Model::Haiku->label()))
            ->missing('reader.body')
            ->missing('reader.bodyHtml')
            ->where('reader.contextMenu.mark', $this->opensMenu(
                static fn (AssertableJson $menu): AssertableJson => $menu
                    ->where('groups', fn (
                        Collection $groups,
                    ): bool => $groups->firstWhere('key', 'related')['items'][0]['label'] === __('agents.actions.open')
                        && $groups->firstWhere('key', 'related')['items'][1]['label'] === __('core.frontend.words.rename'))
                    ->where(
                        'groups',
                        fn (Collection $groups): bool => $groups->doesntContain(
                            'key',
                            DialogReferenceData::to(CommentForm::class)->key,
                        ),
                    )
                    ->where('groups', fn (Collection $groups): bool => $groups->last()['key'] === 'delete')
                    ->where(
                        'groups',
                        fn (Collection $groups): bool => $groups->last()['items'][0]['action']['page']['confirm']
                            === __('agents.actions.delete_question', ['name' => $agent->name]),
                    )
            )));
    }

    public function test_the_reader_offers_the_models_and_efforts_of_the_agents_own_driver_in_its_order(): void
    {
        $this->actor();

        $agent = $this->agentOn($this->codexAccount('Work'));
        $provider = new CodexAccountProvider();
        $models = array_map(static fn (DriverModel $model): string => $model->label(), $provider->models()->all());
        $efforts = array_map(static fn (DriverEffort $effort): string => $effort->label(), $provider->models()->efforts());

        $this->get("/agents/{$agent->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where(
                'recordSettings.0.choices',
                fn (Collection $choices): bool => $choices->pluck('label')->all() === $models,
            )
            ->where(
                'recordSettings.1.choices',
                fn (Collection $choices): bool => $choices->pluck('label')->all() === $efforts,
            ));
    }

    public function test_a_busy_agent_offers_force_with_the_reason_it_is_busy(): void
    {
        $this->actor();

        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: TerminalDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $run = new CreateDriverRunCommand(
            $agent->actorId(),
            'chat',
            DriverRun::hashOf('terminal-token'),
            TerminalDriver::class,
            DriverRunType::Terminal,
            workingFolder: None::create(),
        );

        $this->dispatch($run);

        $question = __('agents.actions.delete_busy_question', [
            'name' => 'Ada',
            'reason' => __('core.drivers.busy_terminal_open'),
        ]);

        $this->get("/agents/{$agent->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.contextMenu.mark', $this->opensMenu(
                static fn (AssertableJson $menu): AssertableJson => $menu
                    ->where(
                        'groups',
                        fn (
                            Collection $groups,
                        ): bool => $groups->last()['items'][0]['label'] === __('agents.actions.force_delete'),
                    )
                    ->where(
                        'groups',
                        fn (Collection $groups): bool => $groups->last()['items'][0]['action']['page']['confirm'] === $question,
                    )
            )));
    }

    public function test_a_saved_session_shows_why_its_image_stayed_and_offers_start_fresh(): void
    {
        $this->actor();

        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $receipt = DriverImageData::from([
            'providerDigest' => 'provider',
            'machine' => 'machine',
            'platform' => 'linux/arm64',
            'imageDigest' => 'sha256:previous',
            'resumeBlock' => ImageResumeBlock::VersionChanged,
        ]);

        $image = Option::fromValue($receipt);

        $this->recordSession($agent, StreamJsonDriver::class, 'claude-1', $image);

        $this->get("/agents/{$agent->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.sections.0.title', __('agents.reader.sessions'))
            ->where('reader.sections.0.lines.0.note', static fn (string $note): bool => str_starts_with(
                $note,
                __('agents.reader.image_version_changed'),
            ))
            ->where('reader.sections.0.lines.0.action.label', __('agents.reader.start_fresh'))
            ->where('reader.sections.0.lines.0.action.isDangerous', false)
            ->where(
                'reader.sections.0.lines.0.action.confirm',
                __('agents.reader.start_fresh_confirm', ['driver' => new ClaudeAccountProvider()->label()]),
            ));
    }

    public function test_messages_whose_turn_gave_up_show_why_and_offer_resume(): void
    {
        $actor = $this->actor();

        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $observation = new DeliveryObservation('inbox:inbox-1:message-1', [
            'message-1',
        ], TurnDeliveryStatus::Waiting, Option::fromValue('The folder is not ready.'));

        $inboxId = $this->openInbox('Deliveries', $actor)->id;

        $this->dispatch(new RecordTurnDeliveryCommand($agent->actorId(), $inboxId, $observation));

        $this->get("/agents/{$agent->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.sections.0.title', __('agents.reader.waiting'))
            ->where('reader.sections.0.lines.0.note', 'The folder is not ready.')
            ->where('reader.sections.0.lines.0.action.label', __('agents.reader.resume')));
    }

    public function test_the_files_an_agent_keeps_are_listed_before_they_are_deleted(): void
    {
        $docker = new SeenDocker();

        $this->app->instance(DockerService::class, $docker);
        $this->app->instance(LockedFileSource::class, new SeenFileSource());

        $docker->output = "file\nsome-digest\n2048 notes.txt\n";

        $this->actor();

        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $this->app->make(ScratchVolumeResolver::class)->volumeOf($agent->actorId());

        $scratchVolumeId = ScratchVolume::query()->sole()->id;
        $dialog = DialogReferenceData::forRecord(AgentFilesDialog::class, $scratchVolumeId);

        $this->get("/agents/{$agent->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.sections.0.title', __('agents.reader.files'))
            ->where('reader.sections.0.lines.0.action.dialog.key', $dialog->key));

        $this->assertDialog("/agents/{$agent->id}", $dialog, fn (AssertableInertia $dialog) => $dialog
            ->where('dialog.sections.0.lines.0.text', 'notes.txt')
            ->where('dialog.sections.0.lines.0.note', '2 KB')
            ->where('dialog.line', __('core.agent_files_dialog.line')));
    }

    public function test_the_agent_shows_the_version_of_its_instructions_and_skills_in_use(): void
    {
        $root = sys_get_temp_dir().'/publishing-'.Str::random(8);

        config(['journal.publishing.root' => $root]);

        $this->actor();

        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $this->app->make(AgentFileInstaller::class)->install($agent, 0);

        $response = $this->get("/agents/{$agent->id}");

        File::deleteDirectory($root);

        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.fields.0.label', __('agents.reader.runs_on'))
            ->where('reader.fields.1.label', __('agents.reader.files_in_use'))
            ->where('reader.fields.1.value', __('agents.reader.version', ['number' => 1]))
            ->missing('reader.fields.2'));
    }

    public function test_an_agent_on_the_users_machine_is_offered_no_account_to_move_to(): void
    {
        $this->actor();

        $this->codexAccount('Work');

        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: TerminalDriver::class, model: 'haiku', effort: 'low'),
            ),
        );

        $groups = $this->menuOn($this->get("/agents/{$agent->id}"))['forms'];

        $actual = array_find(
            $groups,
            static fn (array $found): bool => $found['dialog']['key'] === DialogReferenceData::to(
                SwitchAgentAccountCommand::class,
            )->key,
        );

        $this->assertNull(
            $actual,
        );
    }

    public function test_the_account_form_moves_the_agent_to_the_account_it_sends(): void
    {
        $this->actor();

        $agent = $this->agentOn($this->codexAccount('Work'));
        $target = $this->codexAccount('Home');
        $provider = new CodexAccountProvider();
        $groups = $this->menuOn($this->get("/agents/{$agent->id}"))['forms'];

        $form = array_find(
            $groups,
            static fn (array $found): bool => $found['dialog']['key'] === DialogReferenceData::to(
                SwitchAgentAccountCommand::class,
            )->key,
        );

        $this->from("/agents/{$agent->id}")->post($form['url'], [
            'account' => $target,
            'model' => $provider->models()->keys()[0],
            'effort' => $provider->models()->effortKeys()[0],
        ])->assertRedirect("/agents/{$agent->id}");

        $this->assertSame($target, Agent::query()->findOrFail($agent->id)->account_id);
    }

    public function test_an_online_agent_offers_go_offline_which_takes_it_offline(): void
    {
        $this->actor();

        $agent = $this->agentOn($this->codexAccount('Work'));

        $this->assertNull($this->goOfflineOf($agent->id));

        $this->dispatch(new RecordActorPresenceCommand($agent->actorId));

        $goOffline = $this->goOfflineOf($agent->id);

        $this->assertNotNull($goOffline['action']['page']['confirm']);

        $this->from("/agents/{$agent->id}")->post($goOffline['action']['page']['href']);

        $this->assertFalse($this->app->make(PresenceReader::class)->isOnline($agent->actorId));
    }

    public function test_an_online_agent_on_the_users_machine_offers_no_go_offline(): void
    {
        $this->actor();

        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: TerminalDriver::class, model: 'haiku', effort: 'low'),
            ),
        );

        $this->dispatch(new RecordActorPresenceCommand($agent->actorId));

        $this->assertNull($this->goOfflineOf($agent->id));
    }

    public function test_a_native_child_links_to_its_parent_and_is_only_observed_while_the_parent_names_no_child(): void
    {
        $this->actor();

        $host = $this->host();
        $runId = $this->runOf($host->actorId, 'claude', None::create());

        $this->play($runId, 'claude', 'subagent start');

        $agents = $this->domain(AgentsApi::class);
        $parent = $agents->findOrFailById($host->id);
        $child = Agent::query()->findOrFail($this->newestChildIn('7')->id);

        $this->get(route('agents.show', $child->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.sections.0.title', __('agents.reader.family'))
            ->where('reader.sections.0.lines.0.text', $parent->name)
            ->where('recordSettings', [])
            ->where('reader.contextMenu.mark', $this->opensMenu(
                static fn (AssertableJson $menu): AssertableJson => $menu
                    ->where(
                        'groups',
                        fn (Collection $groups): bool => $groups->firstWhere('key', 'delete')['items'] === [],
                    )
            )));

        $this->get(route('agents.show', $host->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where(
                'reader.sections',
                fn (Collection $sections): bool => ! $sections->contains('title', __('agents.reader.family')),
            ));
    }

    public function test_a_child_of_a_child_shows_its_parent_and_its_main_agent(): void
    {
        [$main, $child] = $this->assignedFamily();

        $grandchild = $this->childOf($child);

        $this->get(route('agents.show', $grandchild->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.sections.0.title', __('agents.reader.family'))
            ->where('reader.sections.0.lines.0.href', route('agents.show', $child->id))
            ->where('reader.sections.0.lines.1.line', __('agents.reader.main_agent'))
            ->where('reader.sections.0.lines.1.href', route('agents.show', $main->id)));
    }

    public function test_an_unknown_agent_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/agents/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    /**
     * The Go offline item of the agent's reader menu; none while the agent is offline.
     *
     * @param  string  $agentId
     * @return array<string, mixed>|null
     */
    private function goOfflineOf(string $agentId): array|null
    {
        $groups = $this->menuOn($this->get("/agents/{$agentId}"))['groups'];
        $items = array_merge(...array_column($groups, 'items'));
        $label = __('agents.actions.go_offline');

        return array_find($items, static fn (array $item): bool => $item['label'] === $label);
    }
}
