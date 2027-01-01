<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Middleware\ActAsDriverRun;
use App\Http\Middleware\AuthorizeRequest;
use App\Http\Middleware\OwnerGuard;
use App\Http\Middleware\SettingGuard;
use App\Http\Support\RouteClass;
use Domain\Chat\Http\Middleware\GuardChat;
use Domain\Integrations\Http\Middleware\ActAsGitCaller;
use Domain\JournalLinks\Http\Middleware\ActAsJournalLinkMiddleware;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionNamedType;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\EngineTestCase;

/**
 * Every address that changes something names who may use it: with a policy, a guard or a request that decides. The few
 * that ask nothing stand here with the reason.
 */
#[WalkerTest]
final class ChangingRouteAccessTest extends EngineTestCase
{
    /**
     * The middleware that decides who may pass; "guest" and "signed" are Laravel's own.
     */
    private const array GUARDS = [
        ActAsDriverRun::class,
        ActAsGitCaller::class,
        ActAsJournalLinkMiddleware::class,
        AuthorizeRequest::class,
        GuardChat::class,
        OwnerGuard::class,
        SettingGuard::class,
        'guest',
        'signed',
    ];

    /**
     * The addresses that ask nothing, by the reason why.
     */
    private const array OPEN = [
        "It makes or changes only what is the viewer's own, and names no record of anyone else." => [
            'POST accounts/logins',
            'POST artifacts/design-systems',
            'POST broadcasting/auth',
            'POST chat-cards/{card}/place',
            'POST drafts',
            'POST integrations/git-servers/{service}',
            'POST integrations/sentry/read',
            'POST journal-invites',
            'POST journal-links',
            'POST logout',
            'POST notifications/unread',
            'POST projects/new',
            'POST secrets',
            'POST settings/store/clear',
            'POST setup/github/account',
            'POST setup/github/repositories',
            'POST setup/local',
            'DELETE setup/local',
            'POST setup/scan',
            'POST setup/security',
            'POST setups/{setup}',
            'POST waiting-chat-page',
            'POST waiting-chat-page/leave',
        ],
        'It works on what every user of the journal shares, such as scripts, profiles and written texts.' => [
            'POST instructions/uploads',
            'POST profiles',
            'POST profiles/{profile}',
            'POST scripts',
            'POST scripts/new',
            'POST scripts/{script}',
            'POST scripts/{script}/chat',
            'POST scripts/{script}/test-runs',
            'POST uploads/texts/{type}/{record}',
        ],
        'What it runs decides for itself: the policy of the command or the tool, or the account the chat works on.' => [
            'POST actions/{command}/{target?}',
            'POST chats',
            'POST confirm-password',
            'POST mcp',
            'DELETE mcp',
        ],
        'It goes on with a draft that is kept for one viewer in one browser, and that only its owner could start.' => [
            'POST integrations/services/{draft}/approve',
            'POST integrations/services/{draft}/approve-change',
            'POST integrations/services/{draft}/read-proposed',
            'POST integrations/services/{draft}/remote-sign-in',
            'POST integrations/services/{draft}/save',
            'POST integrations/services/{draft}/sign-in',
        ],
        'A program calls it with a code or a token of its own, which the request looks up.' => [
            'POST folder-work/next',
            'POST folder-work/{work}/end',
            'POST folder-work/{work}/output',
            'POST git/github/{host}/{path?}',
            'POST integrations/github/connect',
            'POST integrations/imports/credentials',
            'POST integrations/publications/credentials',
            'POST journal-invites/accept',
            'POST journal-invites/preview',
            'POST line-tokens/secret/{secret}',
            'POST machines/connect',
            'POST machines/next',
            'POST plugins/{plugin}/copies/{copy}/files',
            'POST plugins/{plugin}/checks/{run}/files',
            'POST projects/link',
            'POST projects/link/agents',
            'POST projects/link/agents/end',
            'POST projects/link/files',
            'POST projects/transfers',
            'POST projects/transfers/{transfer}/done',
            'POST projects/transfers/{transfer}/files',
            'POST shell-segments/line',
            'POST shell-segments/{segment}',
            'POST shell-segments/{segment}/output',
            'POST terminal/chats/{chat}/continue',
            'POST terminal/chats/{chat}/reconnect',
            'POST terminal/chats/{chat}/withdraw',
            'POST terminal/menus/v1/start',
            'POST terminal/menus/v1/transfers/{transfer}',
            'POST terminal/programs-missing',
            'POST terminal/sessions',
            'POST terminal/sessions/end',
            'POST terminal/starts',
            'POST terminal/starts/{chat}',
        ],
        'The door of Play reads no sign-in: its command takes a one-time code once, and refuses without it.' => [
            'POST play',
            'POST play/screen',
        ],
        'Only the proxy of the demos asks it, at a port of the front door for it alone: every public door says 404.' => [
            'POST demo-door/check',
            'POST demo-door/open',
            'POST demo-door/used',
        ],
        'Its controller asks the policy of the record it names: a signed-in person who may read and change it.' => [
            'POST share/end',
            'POST share/issue',
            'POST share/preview',
            'POST share/show',
            'POST share/update',
        ],
        'Only the credentials container answers it, which only the journal itself reaches.' => [
            'POST credentials/erase',
            'POST credentials/open',
            'POST credentials/seal',
        ],
        'It changes nothing: it only answers what was sent, or names the new address.' => [
            'DELETE agent/mcp/v1',
            'POST artifacts/design-systems/check',
            'POST automation-times',
            'POST automation-trigger-plurals',
            'POST journal-links/preview',
            'POST rules',
            'POST rules/{instruction}',
            'POST scripts/compile',
            'POST scripts/{script}/format',
            'POST share',
        ],
    ];

    public function test_every_address_that_changes_something_asks_who_may(): void
    {
        $unguarded = array_map(self::addressOf(...), array_filter($this->changingRoutes(), $this->asksNothing(...)));

        $this->assertSame(
            [],
            array_values(array_diff($unguarded, self::openAddresses())),
            'Name who may with #[Policy], or put the address under its reason in OPEN.',
        );
    }

    public function test_every_open_address_still_exists_without_a_guard(): void
    {
        $unguarded = array_map(self::addressOf(...), array_filter($this->changingRoutes(), $this->asksNothing(...)));

        $this->assertSame([], array_values(array_diff(self::openAddresses(), $unguarded)));
    }

    /**
     * Every address in OPEN.
     *
     * @return list<string>
     */
    private static function openAddresses(): array
    {
        return array_merge(...array_values(self::OPEN));
    }

    /**
     * The routes that take a request that may change something.
     *
     * @return list<Route>
     */
    private function changingRoutes(): array
    {
        $routes = $this->app->make(Router::class)->getRoutes()->getRoutes();

        return array_values(array_filter(
            $routes,
            static fn (Route $route): bool => self::changingMethodsOf($route) !== [],
        ));
    }

    /**
     * The methods of the route that may change something.
     *
     * @return list<string>
     */
    private static function changingMethodsOf(Route $route): array
    {
        return array_values(array_diff($route->methods(), ['GET', 'HEAD', 'OPTIONS']));
    }

    /**
     * The address of the route with its method, such as "POST chats".
     */
    private static function addressOf(Route $route): string
    {
        return array_first(self::changingMethodsOf($route)).' '.$route->uri();
    }

    /**
     * Whether nothing on the way to the work of the route decides who may.
     */
    private function asksNothing(Route $route): bool
    {
        $middleware = array_map(
            static fn (mixed $name): string => is_string($name) ? Str::before($name, ':') : '',
            $route->gatherMiddleware(),
        );

        return array_intersect($middleware, self::GUARDS) === [] && ! self::hasDecidingRequest($route);
    }

    /**
     * Whether a request the route takes decides itself who may.
     */
    private static function hasDecidingRequest(Route $route): bool
    {
        foreach (RouteClass::of($route) as $controller) {
            foreach (self::requestsOf($controller, $route->getActionMethod()) as $request) {
                if ($request->hasMethod('authorize')) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The form requests the method of the controller takes.
     *
     * @param  class-string  $controller
     * @param  string  $method
     * @return list<ReflectionClass<FormRequest>>
     */
    private static function requestsOf(string $controller, string $method): array
    {
        $class = new ReflectionClass($controller);
        $name = $class->hasMethod($method) ? $method : '__invoke';
        $requests = [];

        if (! $class->hasMethod($name)) {
            return [];
        }

        foreach ($class->getMethod($name)->getParameters() as $parameter) {
            $type = $parameter->getType();

            if ($type instanceof ReflectionNamedType && is_a($type->getName(), FormRequest::class, true)) {
                $requests[] = new ReflectionClass($type->getName());
            }
        }

        return $requests;
    }
}
