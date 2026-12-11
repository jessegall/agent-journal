<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\CommandBus;
use App\Engine\Bus\HandlerRegistry;
use App\Http\Actions\ReaderCommandBuilder;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The one route every action of a page's reader posts to: it runs the command the address names as the signed-in
 * actor and goes back with what the command did.
 */
final readonly class RunReaderActionController
{
    /**
     * The notice of an action whose command gives back nothing that says one.
     */
    private const string DONE = 'Done.';

    public function __construct(
        private HandlerRegistry $handlers,
        private ReaderCommandBuilder $builder,
        private CommandBus $commands,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Runs the named command and goes back to the page, or to the address the action names after it, with its notice.
     */
    public function __invoke(Request $request, string $command): RedirectResponse
    {
        $class = $this->handlers->commandNamed($command)->getOrThrow(new NotFoundHttpException());
        $built = $this->builder->build($class, $this->current->actor(), $request);
        $result = $this->commands->dispatch($built);
        $notice = $this->noticeOf($result, $request);

        return $this->responder->afterAction($request, $notice);
    }

    /**
     * What the action did: the notice of the record it gives back, the one the action names, or that it is done.
     */
    private function noticeOf(mixed $result, Request $request): string
    {
        if ($result instanceof ActionNotice) {
            return $result->actionNotice();
        }

        return $request->string('notice', self::DONE)->toString();
    }
}
