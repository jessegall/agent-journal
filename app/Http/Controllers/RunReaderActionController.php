<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandBuilder;
use App\Engine\Bus\CommandBus;
use App\Engine\Bus\HandlerRegistry;
use App\Engine\Data\Validation\DataValidator;
use App\Engine\Reflection\Reflector;
use App\Http\Actions\PageCommandInput;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Pages\Contracts\CreatedNotice;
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

    /**
     * The verb every command that deletes a record starts with.
     */
    private const string DELETE = 'Delete';

    /**
     * The verb every command that creates a record starts with.
     */
    private const string CREATE = 'Create';

    public function __construct(
        private HandlerRegistry $handlers,
        private CommandBuilder $builder,
        private CommandBus $commands,
        private PageActionResponder $responder,
        private DataValidator $validator,
    ) {}

    /**
     * Runs the named command and goes back to the page with its notice, or to the list when it deleted the page's record.
     */
    public function __invoke(Request $request, string $command): RedirectResponse
    {
        $class = $this->handlers->commandNamed($command)->getOrThrow(new NotFoundHttpException());
        $built = $this->builder->build($class, new PageCommandInput($request, $this->validator));
        $result = $this->commands->dispatch($built);
        $notice = $this->noticeOf($command, $result, $request);

        return $this->responseTo($class, $request, $notice);
    }

    /**
     * Back to the page with the notice, or to the list when the action deleted the record the page showed.
     *
     * @param  class-string<Command>  $command
     * @param  Request  $request
     * @param  string  $notice
     * @return RedirectResponse
     */
    private function responseTo(string $command, Request $request, string $notice): RedirectResponse
    {
        $target = $request->route('target');

        $deletesRecord = is_string($target) && self::deletesItsTarget($command);

        if ($deletesRecord) {
            return $this->responder->afterDelete($target, $notice);
        }

        return $this->responder->backWithNotice($notice);
    }

    /**
     * Whether the command deletes the record it targets, such as a project, and not a part of it, such as one of its copies.
     *
     * @param  class-string<Command>  $command
     * @return bool
     */
    private static function deletesItsTarget(string $command): bool
    {
        foreach (Reflector::of($command)->properties() as $property) {
            foreach ($property->findAttribute(Target::class) as $target) {
                return class_basename($command) === self::DELETE.class_basename($target->class).'Command';
            }
        }

        return false;
    }

    /**
     * What the action did: the notice of the record it made or changed, the one the action names, or that it is done.
     */
    private function noticeOf(string $command, mixed $result, Request $request): string
    {
        $isCreated = $result instanceof CreatedNotice && str_starts_with($command, self::CREATE);

        if ($isCreated) {
            return $result->createdNotice();
        }

        if ($result instanceof ActionNotice) {
            return $result->actionNotice();
        }

        return $request->string('notice', self::DONE)->toString();
    }
}
