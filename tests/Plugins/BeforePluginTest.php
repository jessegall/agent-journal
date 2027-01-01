<?php

declare(strict_types=1);

namespace Tests\Plugins;

use App\Drivers\Claude;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookResponse;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\StateTypeRegistry;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Commands\SwitchPluginOff\SwitchPluginOffCommand;
use Domain\Plugins\Events\ProjectPluginSwitched;
use Domain\Plugins\PluginsDomain;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Domain\Plugins\Triggers\BeforePlugin;
use Domain\Plugins\Triggers\PluginChoices;
use Domain\Plugins\Triggers\PluginToolChoices;
use Domain\Skills\Commands\WriteShippedSkill\WriteShippedSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\ShippedSkillData;
use Domain\Skills\Guards\SkillGuardReader;
use Domain\Skills\SkillsDomain;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(BeforePlugin::class)]
#[RequiresOptionalDomain(SkillsDomain::class)]
#[RequiresOptionalDomain(PluginsDomain::class)]
final class BeforePluginTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsImportedReleases;

    private const string PROJECT = '01JPR0JECTAAAAAAAAAAAAAAAA';

    private Actor $owner;

    private ProjectPluginResource $chosen;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $owner = $this->journalOwner();

        $this->owner = $owner;

        $this->useImportedReleases($owner->actorId());

        $release = $this->approvedImport($owner, '2.0.0', ['project.read', 'tools.run'], [
            'manifestVersion' => 2,
            'tools' => [$this->tool('count'), $this->tool('look')],
        ]);

        $this->chosen = $this->switchedOn($owner, $release, self::PROJECT);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->forgetImportedReleases();

        parent::tearDown();
    }

    public function test_every_tool_or_one_of_the_plugin_waits_for_its_skill(): void
    {
        $agent = $this->agentActor();

        $this->guarding('one', ['tool' => self::IMPORTED_KEY.'_count']);

        $this->assertSame(HookDecision::Deny, $this->calls($agent, self::IMPORTED_KEY.'_count')->decision);
        $this->assertNotSame(HookDecision::Deny, $this->calls($agent, self::IMPORTED_KEY.'_look')->decision);

        $this->guarding('every', []);

        $this->assertSame(HookDecision::Deny, $this->calls($agent, self::IMPORTED_KEY.'_look')->decision);
    }

    public function test_a_plugin_that_is_switched_off_holds_nothing(): void
    {
        $agent = $this->agentActor();

        $this->guarding('every', []);

        $this->assertTrue($this->app->make(StateTypeRegistry::class)->makesCardsStale(ProjectPluginSwitched::class));

        $this->asActor($this->owner, fn () => $this->dispatch(
            new SwitchPluginOffCommand($this->chosen->pluginId, self::PROJECT, $this->chosen->grantRevision),
        ));

        $this->app->forgetScopedInstances();

        $rules = $this->app->make(SkillGuardReader::class)->guardsFor($agent->actorId(), [], [])[0]->rules;

        $this->assertSame([], $rules);
        $this->assertNotSame(HookDecision::Deny, $this->calls($agent, self::IMPORTED_KEY.'_count')->decision);
    }

    public function test_both_fields_of_the_form_read_each_release_that_is_on_once(): void
    {
        $newer = $this->approvedImport($this->journalOwner(), '2.1.0', ['project.read', 'tools.run'], [
            'manifestVersion' => 2,
            'tools' => [$this->tool('count'), $this->tool('measure')],
        ]);

        $this->travel(1)->minutes();
        $this->switchedOn($this->journalOwner(), $newer, '01JPR0JECTBBBBBBBBBBBBBBBB');
        $this->app->forgetScopedInstances();

        $titles = [];
        $queries = $this->queriesOn('project_plugins', function () use (&$titles): void {
            $this->app->make(PluginChoices::class)->choices();

            $titles = array_column($this->app->make(PluginToolChoices::class)->choices(), 'label');
        });

        $this->assertCount(1, $queries);
        $this->assertSame([__('plugins.triggers.any_tool'), 'Count', 'Measure', 'Look'], $titles);
    }

    public function test_one_release_on_more_projects_than_one_query_reads_still_holds_its_tools(): void
    {
        $agent = $this->agentActor();

        $this->guarding('every', []);
        $this->switchOnInProjects(500);
        $this->app->forgetScopedInstances();

        $queries = $this->queriesOn('project_plugins', function () use ($agent): void {
            $this->app->make(SkillGuardReader::class)->guardsFor($agent->actorId(), [], []);
        });

        $this->assertCount(1, $queries);
        $this->assertSame(HookDecision::Deny, $this->calls($agent, self::IMPORTED_KEY.'_look')->decision);
    }

    /**
     * Puts the release that is on in that many projects more, as rows copied from the one there is.
     */
    #[WritesRecords('one release on more projects than one query may read')]
    private function switchOnInProjects(int $count): void
    {
        $row = (array) DB::table('project_plugins')->first();

        foreach (range(1, $count) as $number) {
            DB::table('project_plugins')->insert([
                ...$row,
                'id' => strtolower((string) Str::ulid()),
                'project_id' => strtolower((string) Str::ulid()),
                'checkout_id' => strtoupper((string) Str::ulid()),
            ]);
        }
    }

    /**
     * One tool of the plugin.
     *
     * @param  string  $id
     * @return array<string, mixed>
     */
    private function tool(string $id): array
    {
        return [
            'id' => $id,
            'title' => ucfirst($id),
            'description' => 'Counts.',
            'input' => [
                'type' => 'object',
                'properties' => ['text' => ['type' => 'string']],
            ],
            'runs' => 'now',
            'command' => ['sh', 'tools/count.sh'],
        ];
    }

    /**
     * A shipped skill that is read before the plugin of the row.
     *
     * @param  string  $key
     * @param  array<string, string>  $condition
     * @return void
     */
    private function guarding(string $key, array $condition): void
    {
        $data = CreateSkillData::new(name: $key, description: 'Read first.', body: '# Text');

        $rows = [[
            'key' => 'plugin.before',
            'plugin' => $this->chosen->pluginId,
            ...$condition,
        ]];

        $this->dispatch(new WriteShippedSkillCommand(ShippedSkillData::new($key, $data, $rows)));
    }

    /**
     * The answer to Claude calling the tool of the journal.
     */
    private function calls(Actor $agent, string $tool): HookResponse
    {
        $call = new Claude\HookProtocol()->callOf([
            'hook_event_name' => 'PreToolUse',
            'tool_name' => "mcp__journal__{$tool}",
            'tool_input' => [],
        ]);

        return $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
    }
}
