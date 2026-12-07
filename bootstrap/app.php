<?php

declare(strict_types=1);

use App\Http\Middleware\Agents\AuthenticateAgent;
use App\Http\Middleware\Support\AuthenticateUser;
use App\Http\Middleware\Support\RecordRequest;
use App\Http\Middleware\Web\FillChildPagePlaceholder;
use App\Http\Middleware\Web\HandleInertiaRequest;
use App\Http\Middleware\Web\ReadIdempotencyKey;
use App\Http\Middleware\Web\RequireCheck;
use App\Http\Middleware\Web\RequireDomain;
use App\Http\Middleware\Web\SelectProject;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

// The share-only listener runs this same entry with JOURNAL_LISTENER=sharing in its own process; no request picks it.
if (($_SERVER['JOURNAL_LISTENER'] ?? getenv('JOURNAL_LISTENER')) === 'sharing') {
    return require __DIR__.'/sharing.php';
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // Listeners are registered once, by App\Providers\DomainEventServiceProvider, through its checks.
    ->withEvents(discover: false)
    ->withMiddleware(function (Middleware $middleware): void {
        // Every request is timed and its reads counted and, after its response, kept in the rolling request log; it
        // wraps all the rest.
        $middleware->prepend(RecordRequest::class);
        // The app listens on 127.0.0.1 only, so whatever forwards to it is the server's own HTTPS proxy.
        $middleware->trustProxies(at: '*');
        // An agent call is authenticated before it is throttled: the MCP rate limit counts per agent session.
        $middleware->prependToPriorityList(before: ThrottleRequests::class, prepend: AuthenticateAgent::class);
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: AuthenticateUser::class);
        // A browser's project choice is read once its user is known, so a guest's choice is refused.
        $middleware->appendToPriorityList(after: AuthenticateUser::class, append: SelectProject::class);
        $middleware->alias([
            'journal.user' => AuthenticateUser::class,
            'journal.check' => RequireCheck::class,
            'journal.domain' => RequireDomain::class,
        ]);
        // A message body is kept exactly as typed, and a project file's text exactly as its host read it, its leading and
        // trailing spaces and newlines included.
        $middleware->trimStrings(except: [
            'body',
            fn (Request $request) => $request->is('host/reports/project-reads/*', 'scripts/*/draft/*', 'scripts/templates'),
        ]);
        // Host and hook calls keep empty strings such as the response from a silent shell command.
        $middleware->convertEmptyStringsToNull(except: [
            fn (Request $request) => $request->is('host/*', 'scripts/*/draft/*', 'scripts/templates', 'accounts/profiles/*/settings/*')
                || ($request->isMethod('POST') && $request->is('hooks/*')),
        ]);
        // A user's write is receipted under the Idempotency-Key header it carries.
        $middleware->web(append: [
            ReadIdempotencyKey::class,
            SelectProject::class,
            FillChildPagePlaceholder::class,
            HandleInertiaRequest::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // An install line's ticket, a relay's credential, a device code, a command's input and a sign-in's code, key
        // or token never reach a flashed session or an exception report.
        $exceptions->dontFlash(['ticket', 'hostCredential', 'deviceCode', 'stdin', 'code', 'value', 'token']);
        // Every reported failure names its class and its message, whatever the page or the JSON answer says of it; a
        // failure's own context(), such as a committed listener's event and listener, is merged in by the handler.
        $exceptions->context(fn (Throwable $failure): array => [
            'failure' => $failure::class,
            'message' => $failure->getMessage(),
        ]);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->routeIs('accounts.challenge')
                || $request->is('api/*')
                || $request->expectsJson(),
        );
        $exceptions->respond(function (Response $response, Throwable $failure, Request $request): Response {
            if ($request->routeIs('accounts.challenge')) {
                $response->headers->set('Cache-Control', 'no-store');
            }

            return $response;
        });
    })->create();
