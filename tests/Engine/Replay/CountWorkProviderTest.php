<?php

declare(strict_types=1);

namespace Tests\Engine\Replay;

use App\Engine\Files\Contracts\JournalFilesystem;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use Illuminate\Contracts\Redis\Factory;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Octane\Events\RequestReceived;
use Laravel\Octane\Events\RequestTerminated;
use Override;
use Tests\Fixtures\DockCards\Bookmark;
use Tests\Hooks\Counting\CountWorkProvider;
use Tests\Hooks\Counting\HeldCounts;
use Tests\Hooks\Counting\WorkCounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsBookmarks;

#[TestSubject(CountWorkProvider::class)]
final class CountWorkProviderTest extends EngineTestCase
{
    use SeedsBookmarks;

    private KeptCounts $kept;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->kept = new KeptCounts();

        $this->app->instance(Factory::class, $this->kept);
        $this->app->register(CountWorkProvider::class);
    }

    public function test_a_command_counts_with_the_queries_records_and_events_it_took(): void
    {
        $this->actor();

        $this->bookmark();

        $this->assertSame(1, $this->kept->of('commands', 'CreateBookmarkCommand'));
        $this->assertSame(1, $this->kept->of('models written', 'Bookmark'));
        $this->assertSame(1, $this->kept->of('queries', 'fixture_bookmarks'));

        $took = $this->kept->costsOf('command CreateBookmarkCommand');

        $this->assertSame(1, $took[WorkCounts::TIMES]);
        $this->assertGreaterThanOrEqual(1, $took['queries']);
        $this->assertSame(1, $took['models written']);
    }

    #[WritesRecords('A save that changes nothing and one that changes a title, which no command does.')]
    public function test_a_save_counts_as_written_only_when_it_changes_the_record(): void
    {
        $this->actor();

        $bookmark = Bookmark::query()->findOrFail($this->bookmark()->id);

        $this->seedAsCommand(static fn () => $bookmark->save());

        $bookmark->title = 'Price list';

        $this->seedAsCommand(static fn () => $bookmark->save());

        // The counts are written down at the end of a command, and this one writes a second record.
        $this->bookmark();

        $this->assertSame(3, $this->kept->of('models written', 'Bookmark'));
    }

    public function test_an_answer_counts_with_its_bytes_and_what_was_asked(): void
    {
        $id = '01jaaaaaaaaaaaaaaaaaaaaaaa';

        $this->answer(Request::create("/chats/{$id}", server: ['HTTP_X_INERTIA' => 'true']), 'twelve bytes');
        $this->answer(Request::create('/agent/mcp/v1', 'POST', server: ['HTTP_MCP_NAME' => 'tasks_index']), '{}');

        $this->assertSame(12, $this->kept->of('bytes of answers', 'page chats/#'));
        $this->assertSame(1, $this->kept->costsOf('page chats/#')[WorkCounts::TIMES]);
        $this->assertSame(1, $this->kept->costsOf('tool tasks_index')[WorkCounts::TIMES]);
        $this->assertSame(2, $this->kept->costsOf('after an answer')[WorkCounts::TIMES]);
    }

    public function test_a_tool_that_answered_with_an_error_and_a_hook_that_failed_in_a_container_are_counted(): void
    {
        $tool = static fn (): Request => Request::create('/agent/mcp/v1', 'POST', server: ['HTTP_MCP_NAME' => 'tasks_index']);

        $this->answer($tool(), '{"result":{"isError":false}}');
        $this->answer($tool(), '{"result":{"isError":true}}');
        $this->answer($tool(), '{"error":{"code":-32602}}');
        $this->answer(Request::create('/played/hook-failed/PreToolUse'), '');

        $this->assertSame(2, $this->kept->of(HeldCounts::TOOL_ERRORS, 'tool tasks_index'));
        $this->assertSame(1, $this->kept->of(HeldCounts::HOOK_ERRORS, 'PreToolUse'));
    }

    public function test_the_programs_of_hooks_in_a_container_count_for_their_event_and_not_as_a_request(): void
    {
        $this->answer(Request::create('/played/hook-programs/PreToolUse/10/20'), '');
        $this->answer(Request::create('/played/hook-programs/PreToolUse/5/16'), '');

        $took = $this->kept->costsOf('hook PreToolUse');

        $this->assertSame(15, $took[WorkCounts::TIMES]);
        $this->assertSame(36, $took[HeldCounts::PROGRAMS]);
        $this->assertSame(0, $this->kept->of(WorkCounts::TOTALS, 'requests answered'));
    }

    public function test_files_count_by_their_folder_with_their_bytes(): void
    {
        Storage::fake('local');

        $folder = $this->temporaryFolder();

        File::put("{$folder}/one.txt", 'four');
        $this->app->make(JournalFilesystem::class)->get("{$folder}/one.txt");
        Storage::disk('local')->put('notes/2.md', 'seven b');

        $this->bookmark();

        $this->assertSame(4, $this->kept->totalOf('bytes of files read'));
        $this->assertSame(1, $this->kept->totalOf('files read'));
        $this->assertGreaterThanOrEqual(4, $this->kept->totalOf('bytes of files written'));
    }

    public function test_the_cache_and_requests_to_other_programs_count_without_what_differs_each_time(): void
    {
        Http::fake();
        Cache::put('chat:01jaaaaaaaaaaaaaaaaaaaaaaa:members', 'two');
        Cache::get('chat:01jbbbbbbbbbbbbbbbbbbbbbbb:members');
        Http::get('http://docker/containers/42/json?size=1');

        $this->bookmark();

        $this->assertSame(1, $this->kept->of('cache writes', 'chat:#:members'));
        $this->assertSame(1, $this->kept->of('cache misses', 'chat:#:members'));
        $this->assertSame(1, $this->kept->of('requests sent out', 'GET http://docker/containers/#/json'));
    }

    public function test_a_broadcast_counts_by_its_name_with_its_bytes(): void
    {
        $steps = $this->app->make('config')->get('broadcasting.connections.reverb.client_options.handler');
        $steps->setHandler(new MockHandler([new Response()]));

        $sent = [
            'name' => 'App\\Http\\Live\\RecordsChanged',
            'channels' => ['users.1'],
            'data' => '{}',
        ];

        new Client(['handler' => $steps])->post('http://reverb/apps/1/events', ['json' => $sent]);

        $this->bookmark();

        $this->assertSame(1, $this->kept->of('broadcasts', 'RecordsChanged'));
        $this->assertSame(strlen(json_encode($sent)), $this->kept->of('bytes of broadcasts', 'RecordsChanged'));
    }

    public function test_the_program_that_plays_counts_nothing(): void
    {
        $kept = new KeptCounts();

        putenv(CountWorkProvider::PLAYER.'=yes');

        $this->refreshApplication();
        $this->app->instance(Factory::class, $kept);
        $this->app->register(CountWorkProvider::class);

        putenv(CountWorkProvider::PLAYER);

        Cache::put('chat', 'two');
        event(new RequestTerminated($this->app, $this->app, new Request(), new \Illuminate\Http\Response()));

        $this->assertSame([], $kept->counts);
    }

    /**
     * Raises what Octane and Laravel do for a request with this answer.
     */
    private function answer(Request $request, string $text): void
    {
        $response = response($text);

        event(new RequestReceived($this->app, $this->app, $request));
        event(new RequestHandled($request, $response));
        event(new RequestTerminated($this->app, $this->app, $request, $response));
    }

    /**
     * A folder that goes at the end of the test.
     */
    private function temporaryFolder(): string
    {
        $folder = storage_path('framework/testing/'.uniqid('counted-', true));

        File::makeDirectory($folder);

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($folder));

        return $folder;
    }
}
