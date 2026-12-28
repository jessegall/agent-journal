<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Middleware\PreventForgedRequests;
use Illuminate\Support\Facades\Route;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PreventForgedRequests::class)]
final class PreventForgedRequestsTest extends EngineTestCase
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->withExceptionHandling();

        Route::post('/test-form', static fn (): string => 'taken')->middleware('web');

        // Laravel lets every form through in a test.
        $this->app['env'] = 'local';
    }

    #[TestWith(['http://192.168.10.2:56700', 200])]
    #[TestWith(['http://192.168.10.2:54700', 419])]
    #[TestWith(['https://192.168.10.2:56700', 419])]
    #[TestWith(['null', 419])]
    public function test_only_a_page_of_this_journal_sends_a_form_without_the_token(string $origin, int $status): void
    {
        $this->post('http://192.168.10.2:56700/test-form', [], ['Origin' => $origin])->assertStatus($status);
    }

    public function test_a_form_of_nobody_knows_where_is_refused(): void
    {
        $this->post('http://192.168.10.2:56700/test-form')->assertStatus(419);
    }
}
