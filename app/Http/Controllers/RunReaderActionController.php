<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandBuilder;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\HandlerRegistry;
use App\Engine\Data\Validation\DataValidator;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use App\Http\Actions\PageCommandInput;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Pages\Contracts\CreatedAddress;
use App\Http\Pages\Contracts\CreatedNotice;
use App\Http\Responses\Contracts\PageActionResponder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The one route every action of a page's reader posts to: it runs the command the address names as the signed-in
 * actor and goes back with what the command did, or to the page of the record it created.
 */
final readonly class RunReaderActionController
{
    /**
     * The notice of an action whose command gives back nothing that says one.
     */
    private const string DONE = 'Done.';

    /**
     * The action word every command that deletes a record starts with.
     */
    private const string DELETE = 'Delete';

    /**
     * The action word every command that creates a record starts with.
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
     * Runs the named command and goes back to the page with its notice, to the list when it deleted the page's record,
     * or to the page of the record it created when that record names one.
     */
    public function __invoke(Request $request, string $command): RedirectResponse
    {
        $class = $this->handlers->commandNamed($command)->getOrThrow(new NotFoundHttpException());
        $built = $this->builder->build($class, new PageCommandInput($request, $this->validator));
        $result = $this->commands->dispatch($built);
        $notice = $this->noticeOf($command, $result, $request);

        return $this->responseTo($class, $request, $notice, $result);
    }

    /**
     * Back to the page with the notice, to the list when the action deleted the record the page showed, or to the page
     * of the record the action created.
     *
     * @param  class-string<Command>  $command
     * @param  Request  $request
     * @param  string  $notice
     * @param  mixed  $result
     * @return RedirectResponse
     */
    private function responseTo(string $command, Request $request, string $notice, mixed $result): RedirectResponse
    {
        $opensCreated = $result instanceof CreatedAddress && self::createsRecord($command);

        if ($opensCreated) {
            return $this->responder->redirectWithNotice($result->createdAddress(), $notice);
        }

        $target = $request->route('target');

        $deletesRecord = is_string($target) && self::deletesItsTarget($command);

        if ($deletesRecord) {
            return $this->responder->afterDelete($target, $notice);
        }

        if (Option::fromValue($notice)->isEmpty()) {
            return $this->responder->back();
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
     * Whether the command creates a record, by the action word its name starts with.
     */
    private static function createsRecord(string $command): bool
    {
        return str_starts_with(class_basename($command), self::CREATE);
    }

    /**
     * What the action did: the notice of the record it made, the one the action names, which is empty for one that says
     * nothing, the one of the record it changed, or that it is done.
     */
    private function noticeOf(string $command, mixed $result, Request $request): string
    {
        $isCreated = $result instanceof CreatedNotice && self::createsRecord($command);

        if ($isCreated) {
            return $result->createdNotice();
        }

        if (! $request->has('notice')) {
            return self::changedNoticeOf($result);
        }

        return $request->string('notice')->toString();
    }

    /**
     * The notice of the record the action changed, or that it is done.
     */
    private static function changedNoticeOf(mixed $result): string
    {
        if ($result instanceof ActionNotice) {
            return $result->actionNotice();
        }

        return self::DONE;
    }
}
