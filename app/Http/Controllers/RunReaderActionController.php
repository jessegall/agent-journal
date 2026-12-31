<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Engine\Bus\CommandBuilder;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Enums\PageOutcome;
use App\Engine\Bus\HandlerRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\PageCommandAccess;
use App\Http\Actions\PageCommandInput;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Pages\Contracts\CreatedAddress;
use App\Http\Pages\Contracts\CreatedNotice;
use App\Http\Pages\Contracts\CreatedReference;
use App\Http\Pages\Contracts\UndoableNotice;
use App\Http\Passwords\PasswordRule;
use App\Http\Requests\ActionRunRequest;
use App\Http\Responses\Contracts\PageActionResponder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The one route every action of a page's reader posts to: it runs the command the address names as the signed-in
 * actor and goes back with what the command did, or to the page of the record it created.
 */
final readonly class RunReaderActionController
{
    public function __construct(
        private HandlerRegistry $handlers,
        private CommandBuilder $builder,
        private CommandBus $commands,
        private PageActionResponder $responder,
        private PageCommandAccess $access,
        private PasswordRule $passwords,
    ) {}

    /**
     * Runs the named command and goes back to the page with its notice, to the list when it deleted the page's record,
     * or to the page of the record it created when that record names one. A request for JSON, sent by a
     * page that is already left, gets nothing back.
     */
    public function __invoke(
        ActionRunRequest $request,
        PageCommandInput $input,
        string $command,
    ): RedirectResponse|Response {
        $class = $this->handlers->commandNamed($command)
            ->filter($this->access->isForPages(...))
            ->getOrThrow(new NotFoundHttpException());

        $built = $this->builder->build($class, $input);

        $this->access->assertAllowed($built);
        $this->passwords->assertCommandConfirmed($request, $built);

        $result = $this->commands->dispatch($built);

        if ($request->expectsJson()) {
            return new Response(status: Response::HTTP_NO_CONTENT);
        }

        $outcome = $this->access->outcomeOf($class);
        $notice = self::noticeOf($outcome, $result, $request);

        if ($notice->isDefined() && $result instanceof UndoableNotice) {
            $this->responder->offer($result->undoAction());
        }

        return $this->responseTo($outcome, $request, $result, $notice);
    }

    /**
     * To the page of the record the action made or changed when that record names one, to the list when the record of the
     * page is gone, and else, or when the action stays where it is, back to the page with the notice.
     *
     * @param  PageOutcome  $outcome
     * @param  Request  $request
     * @param  mixed  $result
     * @param  Option<string>  $notice
     * @return RedirectResponse
     */
    private function responseTo(
        PageOutcome $outcome,
        Request $request,
        mixed $result,
        Option $notice = new None(),
    ): RedirectResponse {
        if ($request->string('then')->is(ReaderActionAddress::STAYING['then'])) {
            return $this->stay($result, $notice);
        }

        if ($outcome->isOneOf(PageOutcome::NewRecord, PageOutcome::Record) && $result instanceof CreatedAddress) {
            return $this->responder->redirectWithNotice($result->createdAddress(), $notice);
        }

        $target = $request->route('target');

        if ($outcome === PageOutcome::List && is_string($target)) {
            return $this->responder->afterDelete($target, $notice);
        }

        return $this->responder->backWithNotice($notice);
    }

    /**
     * Back to the page with the notice, and with the record the action made when a form there goes on with it.
     *
     * @param  mixed  $result
     * @param  Option<string>  $notice
     * @return RedirectResponse
     */
    private function stay(mixed $result, Option $notice = new None()): RedirectResponse
    {
        if ($result instanceof CreatedReference) {
            return $this->responder->backWithCreated($result->createdReference(), $notice);
        }

        return $this->responder->backWithNotice($notice);
    }

    /**
     * What the action did: the notice the action names, or else that of the record it made or changed; none for an action
     * that shows none.
     *
     * @param  PageOutcome  $outcome
     * @param  mixed  $result
     * @param  Request  $request
     * @return Option<string>
     */
    private static function noticeOf(PageOutcome $outcome, mixed $result, Request $request): Option
    {
        $named = Option::fromValue($request->string('notice')->toString());

        if ($named->isDefined()) {
            return $named->filterNot(
                static fn (string $notice): bool => $notice === ReaderActionAddress::QUIET['notice'],
            );
        }

        if ($outcome === PageOutcome::NewRecord && $result instanceof CreatedNotice) {
            return new Some($result->createdNotice());
        }

        return Option::when($result instanceof ActionNotice, static fn (): string => $result->actionNotice());
    }
}
