<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Controllers\RenderPageController;
use App\Http\Middleware\ShareEndpointRequest;
use Illuminate\Contracts\Validation\ValidatesWhenResolved;
use Illuminate\Support\Facades\Route;
use Override;
use Tests\Fixtures\EndpointRequests\ShelfRequest;
use Tests\Fixtures\EndpointRequests\ShelfShowPage;
use Tests\Fixtures\EndpointRequests\StoreShelfController;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShareEndpointRequest::class)]
final class ShareEndpointRequestTest extends EngineTestCase
{
    /**
     * How often a request of a shelf was validated.
     */
    private int $validated = 0;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        Route::middleware(['web', ShareEndpointRequest::class])->group(static function (): void {
            Route::get('/test-shelves/{shelf}', RenderPageController::class)->defaults(RenderPageController::PAGE, ShelfShowPage::class);
            Route::post('/test-shelves', StoreShelfController::class);
        });

        $this->app->afterResolving(ValidatesWhenResolved::class, function (object $resolved): void {
            $this->validated += $resolved instanceof ShelfRequest ? 1 : 0;
        });
    }

    public function test_a_page_that_asks_for_the_base_request_is_handed_its_own_validated_once(): void
    {
        $this->get('/test-shelves/seven')->assertInertia(
            static fn ($page) => $page->where('shelf', 'ShelfShowRequest of seven'),
        );

        $this->assertSame(1, $this->validated);
    }

    public function test_the_request_of_a_page_refuses_what_its_base_refuses(): void
    {
        $this->withExceptionHandling();

        $this->from('/')->get('/test-shelves/seven?width=wide')->assertSessionHasErrors('width');
    }

    public function test_whoever_asks_for_the_base_beside_a_controller_is_handed_the_controllers_request(): void
    {
        $this->post('/test-shelves')->assertJson(['isShared' => true]);

        $this->assertSame(1, $this->validated);
    }

    public function test_the_request_of_one_visit_is_not_that_of_the_next(): void
    {
        $this->post('/test-shelves')->assertOk();

        $this->get('/test-shelves/eight')->assertInertia(
            static fn ($page) => $page->where('shelf', 'ShelfShowRequest of eight'),
        );
    }

    public function test_the_base_request_is_itself_again_once_the_page_was_sent(): void
    {
        $this->get('/test-shelves/seven')->assertOk();

        $this->assertSame(ShelfRequest::class, $this->app->make(ShelfRequest::class)::class);
        $this->assertSame($this->app->make(ShelfRequest::class), $this->app->make(ShelfRequest::class));
    }
}
