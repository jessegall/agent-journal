<?php

declare(strict_types=1);

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Http\Exceptions\RecordHidden;
use App\Http\Middleware\ActAsSignedInUser;
use App\Http\Middleware\HoldRequestsDuringUpdate;
use App\Http\Middleware\InertiaMiddleware;
use App\Http\Middleware\KeepSensitiveResponsesPrivate;
use App\Http\Middleware\LimitActionResponse;
use App\Http\Middleware\LoadChildPage;
use App\Http\Middleware\RecordActorSign;
use App\Http\Middleware\RequestQueryRecorder;
use App\Http\Middleware\ResumeUnfinishedSetup;
use App\Http\Middleware\SecurityHeaderMiddleware;
use App\Http\Middleware\ServedRequestRecorder;
use App\Http\Responses\FieldLabeller;
use App\Http\Responses\NotFoundResponder;
use App\Http\Responses\RefusalResponder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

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

        // Only a form's fields are trimmed: a driver's call keeps its text as it was sent.
        $middleware->remove([TrimStrings::class, ConvertEmptyStringsToNull::class]);

        // What is filled in to sign in to a service may start or end with a space, such as a password.
        $middleware->trimStrings(except: ['answers.*']);

        // A request made while an update holds the journal waits for it, in place of a refusal.
        $middleware->replace(PreventRequestsDuringMaintenance::class, HoldRequestsDuringUpdate::class);

        $middleware->append(SecurityHeaderMiddleware::class);
        $middleware->append(RequestQueryRecorder::class);

        $middleware->web(
            append: [
                ActAsSignedInUser::class,
                LimitActionResponse::class,
                LoadChildPage::class,
                InertiaMiddleware::class,
                RecordActorSign::class,
                ResumeUnfinishedSetup::class,
                ServedRequestRecorder::class,
                KeepSensitiveResponsesPrivate::class,
            ],
            prepend: [TrimStrings::class, ConvertEmptyStringsToNull::class],
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A credential, a sign-in code and a message, which may hold one, are never kept in the session to refill a form.
        $exceptions->dontFlash(['token', 'secret', 'code', 'value', 'body', 'key']);

        // A refusal is an answer to whoever asked, not a failure of the journal.
        $exceptions->dontReport(DomainRefusal::class);

        $exceptions->render(static fn (DomainRefusal $refusal, Request $request) => app(RefusalResponder::class)->responseTo($refusal, $request));

        // A form is told what is wrong with a field by the label the field has there.
        $exceptions->map(ValidationException::class, static fn (ValidationException $refused) => app(FieldLabeller::class)->labelled($refused));

        // A page whose record does not exist shows the not-found page; a machine client keeps the plain answer.
        $exceptions->render(function (NotFoundHttpException $notFound, Request $request) {
            $missing = $notFound->getPrevious();

            if ($notFound instanceof RecordHidden && ! $request->expectsJson()) {
                return app(NotFoundResponder::class)->forMissingPage($request);
            }

            $isOtherFailure = ! $missing instanceof ModelNotFoundException || $request->expectsJson();

            if ($isOtherFailure) {
                return null;
            }

            return app(NotFoundResponder::class)->forMissingRecord($request, $missing);
        });
    })
    ->create();
