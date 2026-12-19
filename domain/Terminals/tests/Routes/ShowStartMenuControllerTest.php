<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Terminals\Http\Controllers\ShowStartMenuController;
use Domain\Terminals\Menus\Actions\ContinueConversation;
use Domain\Terminals\Tests\Concerns\LinksFolders;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Tests\Support\TimeLimits\TimeLimit;

#[Tests(ShowStartMenuController::class)]
final class ShowStartMenuControllerTest extends EngineTestCase
{
    use LinksFolders;

    /**
     * The screens per minute.
     */
    private const int SCREENS_PER_MINUTE = 120;

    /**
     * The unknown keys per minute.
     */
    private const int UNKNOWN_KEYS_PER_MINUTE = 10;

    /**
     * The drawn sections.
     */
    private const string DRAWN_SECTIONS = 'header,text,list,button,notice,field,tabs,progress,keys';

    public function test_a_linked_folder_gets_its_projects_start_screen_which_no_cache_keeps(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $response = $this->withToken($key)->getJson('/terminal/menus/v1/start')->assertOk();

        $this->assertSame('start', $response->json('key'));
        $this->assertSame('Journal', $response->json('sections.0.line'));

        $this->assertSame([
            'header',
            'list',
            'field',
            'button',
            'keys',
        ], array_column($response->json('sections'), 'type'));

        $items = $response->json('sections.1.items');
        $actions = array_column($items, 'onSelect', 'key');

        $this->assertSame(['program', 'account', 'model', 'effort'], array_slice(array_keys($actions), 0, 4));
        $this->assertContains('folder', array_keys($actions));
        $this->assertSame(new ContinueConversation()->name(), $actions['chats']['type']);
        $this->assertSame('name', $response->json('sections.2.field.name'));

        $this->assertStringStartsWith('/terminal/menus/v1/connection?program=', $actions['connection']['values']['address']);
        $this->assertStringStartsWith('/terminal/menus/v1/project-files?program=', $actions['project-files']['values']['address']);

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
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

        $accountReads = array_filter($queries, static fn (string $query): bool => str_contains($query, 'from "accounts"'));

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

    public function test_permission_questions_are_skipped_by_default_with_the_programs_flag(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $response = $this->withToken($key)->getJson('/terminal/menus/v1/start?program=codex')->assertOk();
        $skip = collect($response->json('sections.1.items'))->firstWhere('key', 'skip');

        $this->assertSame(__('terminals.menus.start.skip_on'), $skip['line']);
        $this->assertSame('on', $response->json('values.skip'));
        $this->assertSame(new CodexAccountProvider()->skipPermissionsFlag()->get(), $response->json('values.skipFlag'));
    }

    public function test_switched_off_the_program_gets_no_flag(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $response = $this->withToken($key)->getJson('/terminal/menus/v1/start?skip=off')->assertOk();

        $this->assertSame('off', $response->json('values.skip'));
        $this->assertNull($response->json('values.skipFlag'));
    }

    public function test_a_program_that_is_gone_is_explained_also_when_the_screen_is_read_again(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $screen = $this->withToken($key)->getJson('/terminal/menus/v1/start?program=nothing')->assertOk();
        $again = $this->withToken($key)->getJson($screen->json('refreshAddress'))->assertOk();

        $this->assertSame('notice', $screen->json('sections.1.type'));
        $this->assertSame($screen->json('sections.1'), $again->json('sections.1'));
        $this->assertSame('claude', $again->json('values.program'));
    }

    public function test_a_refused_registration_shows_on_the_screen_until_something_is_chosen(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $screen = $this->withToken($key)->getJson('/terminal/menus/v1/start?program=codex&notice=not-registered')->assertOk();
        $again = $this->withToken($key)->getJson($screen->json('refreshAddress'))->assertOk();

        $this->assertSame('codex', $screen->json('values.program'));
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

        $lists = array_values(array_filter($screen['sections'], static fn (array $section): bool => $section['type'] === 'list'));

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
