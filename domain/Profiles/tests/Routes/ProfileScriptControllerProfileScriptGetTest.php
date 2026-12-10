<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Sessions\Support\StartProfileKey;
use ArrayObject;
use Domain\Profiles\Commands\RunScriptTest\RunScriptTestCommand;
use Domain\Profiles\Http\Pages\Profiles\Script\ProfileScriptPage;
use Domain\Scripts\Commands\SaveScriptTemplate\SaveScriptTemplateCommand;
use Domain\Scripts\Data\ScriptScenario;
use Domain\Scripts\Data\ScriptScenarioStep;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Jobs\AdvanceScriptTest;
use Domain\Scripts\Models\ScriptTestStep;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner opens the script editor of one profile; a user it is hidden from is refused.
 */
#[TestsRoute('GET', 'scripts.profile-script')]
final class ProfileScriptControllerProfileScriptGetTest extends GuardedRouteEntryTestCase
{
    private const string PROFILE = 'agent';

    /**
     * What opening the test controls selects.
     */
    private const array TEST_CONTROLS = ['testRuns', 'testInputs', 'playSetup'];

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside();
    }

    public function test_the_script_result_uses_the_profile_in_the_route(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $journal->get('scripts.profile-script', ['profile' => 'draft-test'], ['profile' => 'ignored'])
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component(ProfileScriptPage::COMPONENT)
                ->where('profile', 'draft-test')
                ->missing('script')
                ->has('texts.loading')
                ->has('saveForm.sendLabel')
                ->has('saveTemplateForm.sendLabel')
                ->has('loadTemplateForm.sendLabel')
                ->has('editorPanels')
                ->missing('scriptEditorChat')
                ->missing('editorConversation')
                ->missing('editorMembers')
                ->missing('editorUnreadCount')
                ->missing('editorRunningCommand')
                ->missing('editorDebugLines')
                ->loadDeferredProps(fn (AssertableInertia $loaded) => $loaded
                    ->where('script.draft.profile', 'draft-test')
                    ->has('script.draft.diagnostics')
                    ->missing('script.language')));
    }

    public function test_the_examples_load_only_when_requested_and_without_the_script(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $journal->get('scripts.profile-script', ['profile' => 'draft-test'])
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->missing('examples')
                ->missing('script')
                ->reloadOnly('examples', fn (AssertableInertia $opened) => $opened
                    ->has('examples.0.key')
                    ->missing('script'))
                ->loadDeferredProps('script', fn (AssertableInertia $loaded) => $loaded
                    ->where('script.draft.profile', 'draft-test')
                    ->missing('examples')));
    }

    public function test_the_test_badge_reloads_alone_from_the_newest_run(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $this->runScriptTests(1);

        $journal->get('scripts.profile-script', ['profile' => self::PROFILE])
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('latestTest.failedSteps', 0)
                ->missing('testRuns')
                ->reloadOnly('latestTest', fn (AssertableInertia $badge) => $badge
                    ->has('latestTest.id')
                    ->missing('script')
                    ->missing('testRuns')
                    ->missing('testInputs')));
    }

    public function test_opening_the_test_controls_loads_runs_inputs_and_setup_together(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $this->runScriptTests(1);

        $journal->get('scripts.profile-script', ['profile' => self::PROFILE])
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->missing('testInputs')
                ->missing('playSetup')
                ->reloadOnly(self::TEST_CONTROLS, fn (AssertableInertia $opened) => $opened
                    ->has('testRuns', 1)
                    ->has('testInputs')
                    ->has('playSetup')
                    ->missing('script')));
    }

    public function test_paging_the_saved_templates_selects_them_alone_and_leaves_the_examples_out(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $saved = $journal->run(new SaveScriptTemplateCommand(
            name: 'Branch review',
            description: 'Ask for the diff.',
            source: new ScriptSource('# Review the branch'),
        ))->get();

        $journal->get('scripts.profile-script', ['profile' => self::PROFILE], ['template_page' => 1])
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->missing('savedTemplates')
                ->missing('templateExamples')
                ->reloadOnly('savedTemplates', fn (AssertableInertia $paged) => $paged
                    ->where('savedTemplates.search', '')
                    ->where('savedTemplates.saved.data.0.key', $saved->id)
                    ->missing('savedTemplates.saved.data.0.source')
                    ->where('savedTemplates.saved.meta.current_page', 1)
                    ->where('savedTemplates.saved.meta.next_page_url', null)
                    ->missing('templateExamples')
                    ->missing('script')));
    }

    public function test_searching_the_templates_narrows_the_saved_choices_and_the_examples(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $journal->run(new SaveScriptTemplateCommand(
            name: 'Branch review',
            description: 'Ask for the diff.',
            source: new ScriptSource('# Review the branch'),
        ));
        $journal->run(new SaveScriptTemplateCommand(
            name: 'Deploy notes',
            description: 'Write the notes.',
            source: new ScriptSource('# Deploy'),
        ));

        $journal->get('scripts.profile-script', ['profile' => self::PROFILE], ['template_search' => 'review'])
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->reloadOnly(['savedTemplates', 'templateExamples'], fn (AssertableInertia $found) => $found
                    ->where('savedTemplates.search', 'review')
                    ->has('savedTemplates.saved.data', 1)
                    ->where('savedTemplates.saved.data.0.name', 'Branch review')
                    ->where('templateExamples.0.key', 'review-a-working-tree')
                    ->where('templateExamples', fn ($examples): bool => collect($examples)
                        ->every(fn (array $choice): bool => str_contains(
                            mb_strtolower($choice['name'].' '.$choice['description']),
                            'review',
                        )))));
    }

    public function test_twelve_runs_read_their_steps_in_one_query_as_one_run_does(): void
    {
        $this->journal->owner()->installProfiles();
        $this->runScriptTests(1);
        $this->assertSame(1, $this->stepReadsOfTheRunList());

        $this->runScriptTests(11);
        $this->assertSame(1, $this->stepReadsOfTheRunList());
    }

    public function test_the_language_drivers_and_installation_keep_their_once_keys_across_visits(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $first = $this->onceKeysOf($journal);

        $this->assertSame(['drivers', 'installation', 'language', 'shell'], array_keys($first));
        $this->assertStringStartsWith('language:', $first['language']);
        $this->assertSame($first, $this->onceKeysOf($journal));
    }

    public function test_a_changed_driver_list_gives_the_drivers_a_new_once_key(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $before = $this->onceKeysOf($journal);

        $this->app->make(Repository::class)->set('journal.terminal_drivers', []);
        $this->app->forgetInstance(DriverService::class);
        $after = $this->onceKeysOf($journal);

        $this->assertNotSame($before['drivers'], $after['drivers']);
        $this->assertSame($before['language'], $after['language']);
        $this->assertSame($before['installation'], $after['installation']);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters([
                'profile' => 'draft-test',
            ])
            ->hiddenFrom('Member');
    }

    private function runScriptTests(int $count): void
    {
        Queue::fake([AdvanceScriptTest::class]);
        $scenario = new ScriptScenario('claude-code', [new ScriptScenarioStep('stop')]);
        $profile = StartProfileKey::fromString(self::PROFILE);

        for ($made = 0; $made < $count; $made++) {
            $this->journal->asOwner(new RunScriptTestCommand($profile, workingVersion: 0, scenario: $scenario));
        }
    }

    /**
     * The key each once-sent prop of the script page is kept under, by prop, as the page's response names them.
     *
     * @return array<string, string>
     */
    private function onceKeysOf(TestJournal $journal): array
    {
        $page = $journal->get('scripts.profile-script', ['profile' => self::PROFILE])->viewData('page');
        $keys = array_combine(array_column($page['onceProps'], 'prop'), array_keys($page['onceProps']));
        ksort($keys);

        return $keys;
    }

    /**
     * The queries that read run steps while the run list reloads alone.
     */
    private function stepReadsOfTheRunList(): int
    {
        $stepTable = new ScriptTestStep()->getTable();
        $readsSteps = '/from ["`]?'.$stepTable.'["`]?(\s|$)/i';
        $reads = new ArrayObject(['steps' => 0]);
        $response = $this->actingAs($this->journal->ownerUser())
            ->get(route('scripts.profile-script', ['profile' => self::PROFILE]));

        $response->assertInertia(function (AssertableInertia $page) use ($reads, $readsSteps): void {
            $this->app->make(DatabaseManager::class)->listen(
                fn (QueryExecuted $query) => $reads['steps'] += preg_match($readsSteps, $query->sql),
            );
            $page->reloadOnly('testRuns', fn (AssertableInertia $runs) => $runs->has('testRuns'));
        });

        return $reads['steps'];
    }
}
