<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Http;

use App\Deprecated\Http\Middleware\Web\SetupSlideFlash;
use Illuminate\Http\Request;
use Inertia\ResponseFactory;
use Symfony\Component\HttpFoundation\Response;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

/**
 * A Back visit's header is flashed as the side its page slides in from; a visit without it flashes nothing.
 */
#[TestsMachinery(SetupSlideFlash::class)]
final class SetupSlideFlashTest extends TestCase
{
    public function test_a_back_visit_flashes_its_side(): void
    {
        $request = $this->handle([SetupSlideFlash::HEADER => 'back']);
        $flashed = $this->app->make(ResponseFactory::class)->getFlashed($request);

        $this->assertSame([SetupSlideFlash::FLASH_KEY => 'back'], $flashed);
    }

    public function test_any_other_visit_flashes_nothing(): void
    {
        $request = $this->handle([]);

        $this->assertSame([], $this->app->make(ResponseFactory::class)->getFlashed($request));
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function handle(array $headers): Request
    {
        $request = Request::create('/account-setup/name');
        $request->headers->add($headers);
        $request->setLaravelSession($this->app->make('session.store'));

        $this->app->make(SetupSlideFlash::class)->handle($request, fn (Request $handled) => new Response());

        return $request;
    }
}
