<?php

declare(strict_types=1);

namespace Tests\Unit\Connections;

use App\Connections\Exceptions\InstanceAddressRefused;
use App\Connections\Integrations\CallbackAddress;
use App\Http\Middleware\Connections\GuardCallbackRequest;
use Illuminate\Http\Request;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\Router;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

/**
 * The callback listener answers only its fixed addresses on the configured callback host (doc 169 revision 5,
 * sections 7, 9 and 12): its address comes from configuration, never from a request, and every other host, path and
 * method is refused as not found before anything of it is read.
 */
final class CallbackListenerTest extends TestCase
{
    private const string ORIGIN = 'https://callbacks.journal.example';

    public function test_a_return_address_is_built_from_the_configured_origin_and_a_fixed_path(): void
    {
        $address = CallbackAddress::at(self::ORIGIN);

        $this->assertSame('https://callbacks.journal.example/integrations/callback/gitlab/authorization', $address->returnFor('gitlab', 'authorization'));
        $this->assertSame('callbacks.journal.example', $address->host());
        $this->assertThrows(fn () => $address->returnFor('gitlab', 'anything'), InstanceAddressRefused::class);
    }

    /**
     * @return array<string, array{string, string, int}>
     */
    public static function requests(): array
    {
        return [
            'the callback host' => ['GET', 'https://callbacks.journal.example/integrations/callback/gitlab/authorization', Response::HTTP_OK],
            'another host' => ['GET', 'https://journal.example/integrations/callback/gitlab/authorization', Response::HTTP_NOT_FOUND],
            'a forwarded host is not trusted' => ['GET', 'https://evil.example/integrations/callback/gitlab/authorization', Response::HTTP_NOT_FOUND],
            'a write' => ['POST', 'https://callbacks.journal.example/integrations/callback/gitlab/authorization', Response::HTTP_NOT_FOUND],
        ];
    }

    #[DataProvider('requests')]
    public function test_only_reads_on_the_callback_host_pass_the_guard(string $method, string $url, int $status): void
    {
        $request = Request::create($url, $method);
        $request->headers->set('X-Forwarded-Host', 'callbacks.journal.example');

        $response = new GuardCallbackRequest(self::ORIGIN)->handle($request, fn () => new Response('', Response::HTTP_OK));

        $this->assertSame($status, $response->getStatusCode());
    }

    public function test_with_no_callback_origin_configured_nothing_passes(): void
    {
        $request = Request::create(self::ORIGIN.'/integrations/callback/gitlab/authorization');

        $response = new GuardCallbackRequest('')->handle($request, fn () => new Response('', Response::HTTP_OK));

        $this->assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
    }

    public function test_the_listener_routes_only_its_fixed_addresses_and_refuses_each_until_authorization_exists(): void
    {
        // The listener's own bootstrap does the same: every route is replaced by the callback routes alone.
        $router = $this->app->make(Router::class);
        $router->setRoutes(new RouteCollection());
        $router->group([], base_path('routes/connections/integration-callbacks.php'));
        $ticket = str_repeat('a', 43);

        foreach (["/integrations/callback/handoff/{$ticket}", "/integrations/callback/continue/{$ticket}", '/integrations/callback/gitlab/registration'] as $path) {
            $response = $router->dispatch(Request::create(self::ORIGIN.$path));

            $this->assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
            $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        }

        foreach (['/integrations/callback/gitlab/elsewhere', '/integrations', '/login', '/integrations/callback/handoff/short'] as $path) {
            $this->assertThrows(fn () => $router->dispatch(Request::create(self::ORIGIN.$path)), NotFoundHttpException::class);
        }
    }
}
