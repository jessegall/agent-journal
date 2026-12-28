<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Responses\DriverFailureResponder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Throwable;

#[TestSubject(DriverFailureResponder::class)]
final class DriverFailureResponderTest extends EngineTestCase
{
    /**
     * What Postgres says while it starts again.
     */
    private const string AWAY = 'connection to server at "postgres", port 5432 failed: Connection refused';

    #[TestWith([self::AWAY, 503, 'core.http.driver_failure.journal_away'])]
    #[TestWith(['relation "notes" does not exist', 500, 'core.http.driver_failure.journal_failed'])]
    public function test_a_driver_reads_one_line_and_never_the_query_or_the_trace(
        string $message,
        int $status,
        string $key,
    ): void {
        $this->failWith(new QueryException('pgsql', 'select secret', [], new RuntimeException($message)));

        $response = $this->withToken('token')->get('/trial/fault')->assertStatus($status);

        $this->assertSame(__($key), $response->getContent());
    }

    public function test_a_browser_and_a_missing_page_keep_their_own_answer(): void
    {
        $this->failWith(new RuntimeException('Broken'));

        $this->assertStringContainsString('Broken', (string) $this->get('/trial/fault')->getContent());

        Route::get('/trial/gone', static fn () => abort(404));

        $this->withToken('token')->get('/trial/gone')->assertNotFound();
    }

    /**
     * Has an address of the journal fail with this, in development.
     */
    private function failWith(Throwable $failure): void
    {
        config(['app.debug' => true]);

        Route::get('/trial/fault', static fn () => throw $failure);

        $this->withExceptionHandling();
    }
}
