<?php

declare(strict_types=1);

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Docker\LostDockerConnection;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\Option;
use App\Http\Middleware\ActAsSignedInUser;
use App\Http\Middleware\CloseHiddenPages;
use App\Http\Middleware\HoldExampleChanges;
use App\Http\Middleware\HoldRequestsDuringUpdate;
use App\Http\Middleware\InertiaMiddleware;
use App\Http\Middleware\KeepOwnCookies;
use App\Http\Middleware\KeepSensitiveResponsesPrivate;
use App\Http\Middleware\LeaveOutShownItems;
use App\Http\Middleware\LimitActionResponse;
use App\Http\Middleware\LoadChildPage;
use App\Http\Middleware\PreventForgedRequests;
use App\Http\Middleware\RecordActorSign;
use App\Http\Middleware\RememberPageQueries;
use App\Http\Middleware\RequestQueryRecorder;
use App\Http\Middleware\ResumeUnfinishedSetup;
use App\Http\Middleware\RunConfirmedRequest;
use App\Http\Middleware\SecurityHeaderMiddleware;
use App\Http\Middleware\ServedRequestRecorder;
use App\Http\Middleware\StartSession;
use App\Http\Middleware\WallRoutes;
use App\Http\Responses\DriverFailureResponder;
use App\Http\Responses\FieldLabeller;
use App\Http\Responses\NotFoundResponder;
use App\Http\Responses\RefusalResponder;
use App\Http\Support\ViewerTimeZone;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Session;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Console\Exception\CommandNotFoundException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

// A shipped migration still names a class that moved.
AliasLoader::getInstance()->alias('Domain\\Integrations\\Dto\\RepositoryAddress', RepositoryAddress::class);

/*
 * The app as the engine runs it: each domain listed in config/journal.php brings its own routes, listeners and
 * migrations through the engine's service provider.
 */
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withEvents(discover: false)
    ->withMiddleware(function (Middleware $middleware): void {
        // Whatever forwards to the app has a private address: the front door, and an HTTPS proxy or an Ingress before it.
        // What is left is the visitor's own address, which the sign-in limit counts by.
        $middleware->trustProxies(at: ['private_ranges']);

        // The browser writes this one itself.
        $middleware->encryptCookies(except: [ViewerTimeZone::COOKIE]);

        // Only a form's fields are trimmed: a driver's call keeps its text as it was sent.
        $middleware->remove([TrimStrings::class, ConvertEmptyStringsToNull::class]);

        // What is filled in to sign in to a service may start or end with a space, such as a password.
        $middleware->trimStrings(except: ['answers.*']);

        // A request made while an update holds the journal waits for it, in place of a refusal.
        $middleware->replace(PreventRequestsDuringMaintenance::class, HoldRequestsDuringUpdate::class);

        // Outermost, so whatever answers a walled address passes its wall.
        $middleware->prepend(WallRoutes::class);

        $middleware->append(SecurityHeaderMiddleware::class);
        $middleware->append(RequestQueryRecorder::class);

        // Innermost of these, so the request that waited for the password passes the whole router once more.
        $middleware->append(RunConfirmedRequest::class);

        $middleware->web(
            append: [
                RememberPageQueries::class,
                ActAsSignedInUser::class,
                HoldExampleChanges::class,
                LeaveOutShownItems::class,
                LimitActionResponse::class,
                LoadChildPage::class,
                InertiaMiddleware::class,
                CloseHiddenPages::class,
                RecordActorSign::class,
                ResumeUnfinishedSetup::class,
                ServedRequestRecorder::class,
                KeepSensitiveResponsesPrivate::class,
            ],
            prepend: [KeepOwnCookies::class, TrimStrings::class, ConvertEmptyStringsToNull::class],
            replace: [
                // Laravel's own saves the whole session after every request, also after a slow read.
                Session\Middleware\StartSession::class => StartSession::class,
                PreventRequestForgery::class => PreventForgedRequests::class,
            ],
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // The password dialog reads what is wrong itself, in place of the page it stands on.
        $exceptions->shouldRenderJsonWhen(
            static fn (Request $request): bool => $request->is(RunConfirmedRequest::ADDRESS) || $request->expectsJson(),
        );

        // A credential, a sign-in code and a message, which may hold one, are never kept in the session to refill a form.
        $exceptions->dontFlash(['token', 'secret', 'code', 'value', 'body', 'key']);

        // A refusal is an answer to whoever asked, not a failure of the journal.
        $exceptions->dontReport(DomainRefusal::class);

        // A command that does not exist is a mistake of whoever typed or set it up, who reads it on their own screen.
        $exceptions->dontReport(CommandNotFoundException::class);

        // A Docker that cannot be reached gets one warning from the work of the clock, never an error for each call.
        $exceptions->report(static fn (ConnectionException $failure): bool => ! LostDockerConnection::is($failure));

        $exceptions->render(static fn (DomainRefusal $refusal, Request $request) => app(RefusalResponder::class)->responseTo($refusal, $request));

        // A form is told what is wrong with a field by the label the field has there.
        $exceptions->map(ValidationException::class, static fn (ValidationException $refused) => app(FieldLabeller::class)->labelled($refused));

        // A page that is not there shows the not-found page; a program keeps the plain answer.
        $exceptions->render(static fn (NotFoundHttpException $notFound, Request $request) => Option::plainValueOf(
            app(NotFoundResponder::class)->responseTo($notFound, $request),
        ));

        // An agent reads one line in place of the trace a browser shows in development.
        $exceptions->render(static fn (Throwable $failure, Request $request) => Option::plainValueOf(
            app(DriverFailureResponder::class)->responseTo($failure, $request),
        ));
    })
    ->create();
