<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Drivers\Codex\CodexAccountProvider;
use Domain\Terminals\Http\Controllers\ShowStartMenuController;
use Domain\Terminals\Tests\Concerns\LinksFolders;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\TimeLimits\TimeLimit;

#[TestSubject(ShowStartMenuController::class)]
final class ShowStartMenuControllerTest extends EngineTestCase
{
    use LinksFolders;

    private const int SCREENS_PER_MINUTE = 120;

    private const int UNKNOWN_KEYS_PER_MINUTE = 10;

    private const string DRAWN_SECTIONS = 'header,text,list,button,notice,field,tabs,progress,keys';

    public function test_a_linked_folder_gets_its_projects_start_screen_which_no_cache_keeps(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $response = $this->withToken($key)->getJson('/terminal/menus/v1/start')->assertOk();

        $this->assertSame('start', $response->json('key'));
        $this->assertSame('Journal', $response->json('sections.0.line'));

        $actual = array_column($response->json('sections'), 'type');

        $this->assertSame(['header', 'list', 'field', 'button', 'keys'], $actual);

        $items = $response->json('sections.1.items');
        $actions = array_column($items, 'onSelect', 'key');

        $settings = ['journal-connect', 'driver', 'account', 'model', 'effort'];

        $this->assertSame($settings, array_slice(array_keys($actions), 0, 5));
        $this->assertContains('folder', array_keys($actions));
        $this->assertSame('continue_conversation', $actions['chats']['type']);
        $this->assertSame('name', $response->json('sections.2.field.name'));

        $this->assertStringStartsWith(
            '/terminal/menus/v1/connection?driver=',
            $actions['connection']['values']['address'],
        );

        $this->assertStringStartsWith(
            '/terminal/menus/v1/project-files?driver=',
            $actions['project-files']['values']['address'],
        );

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_a_new_chat_starts_on_the_drivers_terminal_model_unless_one_was_chosen(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $fresh = $this->withToken($key)->getJson('/terminal/menus/v1/start?driver=claude')->assertOk();
        $chosen = $this->withToken($key)->getJson('/terminal/menus/v1/start?driver=claude&model=sonnet')->assertOk();

        $this->assertSame(['opus', 'medium'], [$fresh->json('values.model'), $fresh->json('values.effort')]);
        $this->assertSame('sonnet', $chosen->json('values.model'));
    }

    #[TestWith(['codex', ['codex'], false])]
    #[TestWith(['claude,codex', ['claude', 'codex'], true])]
    public function test_only_the_installed_programs_are_offered(string $installed, array $offered, bool $isChoice): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $start = $this->withToken($key)->getJson("/terminal/menus/v1/start?installed={$installed}")->assertOk();

        $keys = array_column($start->json('sections.1.items'), 'key');

        $this->assertSame($isChoice, in_array('driver', $keys, true));
        $this->assertContains($start->json('values.driver'), $offered);
        $this->assertSame($installed, $start->json('values.installed'));
    }

    public function test_the_accounts_are_read_once_for_the_rows_the_values_and_the_revision(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        DB::enableQueryLog();

        $this->withToken($key)->getJson('/terminal/menus/v1/start')->assertOk();

        $queries = array_map(
            static fn (array $query): string => $query['query'].json_encode($query['bindings']),
            DB::getQueryLog(),
        );

        $accountReads = array_filter($queries, str_contains(?, 'from "accounts"'));

        $this->assertNotSame([], $accountReads);
        $this->assertSame(array_unique($accountReads), $accountReads);
    }

    public function test_the_name_in_the_address_opens_in_the_name_field_and_a_copy_is_offered_only_in_a_git_folder(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $plain = $this->withToken($key)->getJson('/terminal/menus/v1/start?name=Work')->assertOk();
        $git = $this->withToken($key)->getJson('/terminal/menus/v1/start?name=Work&git=yes&folder=copy')->assertOk();

        $this->assertSame('Work', $plain->json('sections.2.field.value'));
        $this->assertSame('here', $plain->json('values.folder'));
        $this->assertSame('copy', $git->json('values.folder'));
        $this->assertSame('yes', $git->json('values.git'));
    }

    #[TestWith(['claude', ['Enter', 'C', 'S', 'Esc']])]
    #[TestWith(['codex', ['Enter', 'C', 'Esc']])]
    public function test_c_opens_the_chats_and_stands_beside_the_key_of_the_sessions(string $driver, array $keys): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $sections = $this->withToken($key)
            ->getJson("/terminal/menus/v1/start?driver={$driver}")
            ->assertOk()
            ->json('sections');

        $hints = collect($sections)->firstWhere('type', 'keys')['keys'];

        $this->assertSame($keys, array_column($hints, 'key'));
        $this->assertSame(__('terminals.menus.actions.continue_conversation'), $hints[1]['label']);
    }

    public function test_resume_a_session_is_offered_only_for_a_driver_that_resumes_its_earlier_sessions(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $claude = $this->withToken($key)->getJson('/terminal/menus/v1/start?driver=claude')->assertOk();
        $codex = $this->withToken($key)->getJson('/terminal/menus/v1/start?driver=codex')->assertOk();

        $claudeActions = array_column($claude->json('sections.1.items'), 'onSelect', 'key');
        $codexActions = array_column($codex->json('sections.1.items'), 'onSelect', 'key');

        $this->assertSame('resume_session', $claudeActions['resume']['type']);
        $this->assertArrayNotHasKey('resume', $codexActions);

        $claudeKeys = json_encode(collect($claude->json('sections'))->firstWhere('type', 'keys'));
        $codexKeys = json_encode(collect($codex->json('sections'))->firstWhere('type', 'keys'));
        $sessionsLabel = __('terminals.menus.actions.resume_session');

        $this->assertStringContainsString($sessionsLabel, (string) $claudeKeys);
        $this->assertStringNotContainsString($sessionsLabel, (string) $codexKeys);
    }

    public function test_permission_questions_are_skipped_by_default_with_the_drivers_flag(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $response = $this->withToken($key)->getJson('/terminal/menus/v1/start?driver=codex')->assertOk();
        $skip = collect($response->json('sections.1.items'))->firstWhere('key', 'skip');

        $this->assertSame(__('terminals.menus.start.skip_on'), $skip['line']);
        $this->assertSame('on', $response->json('values.skip'));
        $this->assertSame(new CodexAccountProvider()->skipPermissionsFlag()->get(), $response->json('values.skipFlag'));
    }

    public function test_the_start_names_the_models_to_go_on_with_beside_the_chosen_one(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $response = $this->withToken($key)
            ->getJson('/terminal/menus/v1/start?driver=claude&model=opus')
            ->assertOk();

        $others = explode(',', $response->json('values.otherModels'));

        $this->assertSame('sonnet', $others[0]);
        $this->assertNotContains('opus', $others);
    }

    public function test_switched_off_the_driver_gets_no_flag(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $response = $this->withToken($key)->getJson('/terminal/menus/v1/start?skip=off')->assertOk();

        $this->assertSame('off', $response->json('values.skip'));
        $this->assertNull($response->json('values.skipFlag'));
    }

    public function test_a_driver_that_is_gone_is_explained_also_when_the_screen_is_read_again(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $screen = $this->withToken($key)->getJson('/terminal/menus/v1/start?driver=nothing')->assertOk();
        $again = $this->withToken($key)->getJson($screen->json('refreshAddress'))->assertOk();

        $this->assertSame('notice', $screen->json('sections.1.type'));
        $this->assertSame($screen->json('sections.1'), $again->json('sections.1'));
        $this->assertSame('claude', $again->json('values.driver'));
    }

    public function test_a_refused_registration_shows_on_the_screen_until_something_is_chosen(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $screen = $this->withToken($key)
            ->getJson('/terminal/menus/v1/start?driver=codex&notice=not-registered')
            ->assertOk();

        $again = $this->withToken($key)->getJson($screen->json('refreshAddress'))->assertOk();

        $this->assertSame('codex', $screen->json('values.driver'));
        $this->assertSame(__('terminals.menus.start.not_registered.title'), $again->json('sections.1.notice.title'));
        $this->assertArrayNotHasKey('notice', $again->json('values'));
    }

    public function test_a_request_without_a_folder_key_is_refused(): void
    {
        $this->linkedFolderKey($this->actor());

        $this->withExceptionHandling();

        $this->getJson('/terminal/menus/v1/start')->assertUnauthorized();
    }

    #[TimeLimit(seconds: 10, reason: 'It reads the start screen 121 times to reach the rate limit.')]
    public function test_screens_read_120_times_a_minute_still_leave_starting_a_chat(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->withExceptionHandling();

        foreach (range(1, self::SCREENS_PER_MINUTE) as $ignored) {
            $this->withToken($key)->getJson('/terminal/menus/v1/start')->assertOk();
        }

        $this->withToken($key)->getJson('/terminal/menus/v1/start')->assertTooManyRequests();
        $this->withToken($key)->postJson('/terminal/sessions', ['command' => 'nothing'])->assertUnprocessable();
    }

    public function test_keys_no_folder_holds_are_counted_by_address_and_refused_first(): void
    {
        $this->linkedFolderKey($this->actor());

        $this->withExceptionHandling();

        foreach (range(1, self::UNKNOWN_KEYS_PER_MINUTE) as $ignored) {
            $this->withToken(str_repeat('0', 64))->getJson('/terminal/menus/v1/start')->assertUnauthorized();
        }

        $this->withToken(str_repeat('0', 64))->getJson('/terminal/menus/v1/start')->assertTooManyRequests();
    }

    public function test_a_screen_with_a_section_the_command_cannot_draw_is_refused_as_not_acceptable(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->withExceptionHandling();

        $response = $this->withToken($key)
            ->withHeader('Journal-Screen-Sections', 'header,list,keys')
            ->getJson('/terminal/menus/v1/start')
            ->assertStatus(406);

        $this->assertSame(['field', 'button'], $response->json('missing'));
    }

    public function test_the_journal_command_draws_the_start_screen_it_is_sent(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $screen = $this->withToken($key)->getJson('/terminal/menus/v1/start')->assertOk()->getContent();

        $result = $this->checkedScreen((string) $screen);

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame('start', json_decode($result->output(), true, flags: JSON_THROW_ON_ERROR)['key']);
    }

    public function test_the_journal_command_refuses_a_screen_that_uses_one_key_twice(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $screen = $this->withToken($key)->getJson('/terminal/menus/v1/start')->assertOk()->json();

        $lists = array_values(
            array_filter($screen['sections'], static fn (array $section): bool => $section['type'] === 'list'),
        );

        $screen['sections'][] = $lists[0];

        $result = $this->checkedScreen(json_encode($screen, JSON_THROW_ON_ERROR));

        $this->assertFalse($result->successful());
    }

    /**
     * The screen as the journal command's check gives it back, with the sections the command draws.
     */
    private function checkedScreen(string $screen): ProcessResult
    {
        $sections = json_encode(explode(',', self::DRAWN_SECTIONS), JSON_THROW_ON_ERROR);

        return Process::input($screen)->run([
            'jq',
            '--argjson',
            'sections',
            $sections,
            '-f',
            base_path('resources/terminal/screen-check.jq'),
        ]);
    }
}
