<?php

declare(strict_types=1);

namespace Tests\Machinery\Web;

use App\Http\Middleware\Support\RecordRequest;
use App\Http\Models\RequestLogEntry;
use App\Http\Requests\Log\RequestMask;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * Every request is kept only once its response has gone out, with what it read, with secret paths, headers and fields
 * masked at any depth, and the log keeps no more than its newest requests.
 */
#[TestsMachinery(RecordRequest::class)]
final class RecordRequestsTest extends TestCase
{
    use RefreshHookDatabase;

    /**
     * Every response of an earlier test of the worker kept its request too, and a test that commits its rows leaves
     * them, so each test here starts on an empty log.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->emptyTables('request_logs');
    }

    public function test_a_request_is_kept_after_its_response_with_its_secrets_masked(): void
    {
        $request = $this->jsonRequest(['title' => 'Plan', 'account' => ['api_key' => 'sk-1', 'label' => 'Main']]);
        $middleware = $this->app->make(RecordRequest::class);

        $response = $middleware->handle($request, fn () => new JsonResponse(['token' => 'tk-1', 'id' => 7], 201));
        $keptBeforeTheResponse = RequestLogEntry::query()->count();
        $middleware->terminate($request, $response);
        $entry = RequestLogEntry::query()->sole();

        $this->assertSame(0, $keptBeforeTheResponse);
        $this->assertSame(['POST', '/agent/plans', 201], [$entry->method, $entry->path, $entry->status]);
        $authorization = $entry->request_headers->toCollection()->firstWhere('name', 'authorization');
        $this->assertSame([true, null], [$authorization?->isMasked, $authorization?->value]);
        $this->assertSame(
            ['title' => 'Plan', 'account' => ['api_key' => RequestMask::MASKED, 'label' => 'Main']],
            json_decode((string) $entry->request_body, true),
        );
        $reply = json_decode((string) $entry->response_body, true);
        $this->assertSame(['token' => RequestMask::MASKED, 'id' => 7], $reply);
    }

    public function test_a_failing_write_is_reported_and_never_escapes_the_request(): void
    {
        Exceptions::fake();
        Schema::drop('request_logs');
        $request = $this->jsonRequest(['title' => 'Plan']);
        $middleware = $this->app->make(RecordRequest::class);

        $middleware->terminate($request, $middleware->handle($request, fn () => new JsonResponse([])));

        Exceptions::assertReported(QueryException::class);
    }

    public function test_the_log_keeps_only_its_newest_requests(): void
    {
        config(['journal.request_log.limit' => 2]);
        $middleware = $this->app->make(RecordRequest::class);

        foreach (['first', 'second', 'third'] as $title) {
            $request = $this->jsonRequest(['title' => $title]);
            $middleware->terminate($request, $middleware->handle($request, fn () => new JsonResponse([])));
        }

        $titles = RequestLogEntry::query()->orderBy('id')->pluck('request_body')
            ->map(fn (string $body) => json_decode($body, true)['title'])->all();
        $this->assertSame(['second', 'third'], $titles);
    }

    public function test_a_served_page_request_is_kept_without_its_page_and_with_what_it_read(): void
    {
        $this->get('/login');

        $entry = RequestLogEntry::query()->sole();
        $this->assertSame(['GET', '/login', null], [$entry->method, $entry->path, $entry->response_body]);
        $this->assertGreaterThan(0, $entry->queries_run);
    }

    public function test_the_secret_in_an_install_share_or_folder_script_path_is_masked(): void
    {
        $this->get('/install/invite-code-1');
        $this->get('/s/share-token-1/page');
        $this->get('/Kx3mQ9vT2pL7wR4nY8bF1cH6jD0sA5gE2uZ9qW3tV7k.sh');

        $paths = RequestLogEntry::query()->orderBy('id')->pluck('path')->all();
        $this->assertSame(
            ['/install/'.RequestMask::MASKED, '/s/'.RequestMask::MASKED.'/page', '/'.RequestMask::MASKED.'.sh'],
            $paths,
        );
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function jsonRequest(array $fields): Request
    {
        return Request::create('/agent/plans', 'POST', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer secret-1',
        ], content: (string) json_encode($fields));
    }
}
