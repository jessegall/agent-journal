<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Attributes\RemovesRecord;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandBuilder;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\HandlerRegistry;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Reflector;
use App\Http\Actions\PageCommandInput;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Contracts\PageCommandGuard;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Pages\Contracts\CreatedAddress;
use App\Http\Pages\Contracts\CreatedNotice;
use App\Http\Requests\ActionRunRequest;
use App\Http\Responses\Contracts\PageActionResponder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The one route every action of a page's reader posts to: it runs the command the address names as the signed-in
 * actor and goes back with what the command did, or to the page of the record it created.
 */
final readonly class RunReaderActionController
{
    /**
     * The action word every command that deletes a record starts with.
     */
    private const string DELETE = 'Delete';

    /**
     * The action word every command that creates a record starts with.
     */
    private const string CREATE = 'Create';

    /**
     * The action words of the commands that end at the page of their record.
     */
    private const array OPENING = ['Draft', 'Restore'];

    public function __construct(
        private HandlerRegistry $handlers,
        private CommandBuilder $builder,
        private CommandBus $commands,
        private PageActionResponder $responder,
        private Journal $journal,
        private CurrentActor $current,
    ) {}

    /**
     * Runs the named command and goes back to the page with its notice, to the list when it deleted the page's record,
     * or to the page of the record it created when that record names one. A request for JSON, sent by a
     * page that is already left, gets nothing back.
     */
    public function __invoke(ActionRunRequest $request, PageCommandInput $input, string $command): RedirectResponse|Response
    {
        $class = $this->handlers->commandNamed($command)->getOrThrow(new NotFoundHttpException());
        $built = $this->builder->build($class, $input);
        $this->assertAllowed($built);

        $result = $this->commands->dispatch($built);

        if ($request->expectsJson()) {
            return new Response(status: Response::HTTP_NO_CONTENT);
        }

        $notice = self::noticeOf($command, $result, $request);

        return $this->responseTo($class, $request, $result, $notice);
    }

    /**
     * Refuses a command a domain does not let the user run on its records.
     */
    private function assertAllowed(Command $command): void
    {
        $user = $this->current->actor();

        foreach ($this->journal->extensions()->implementing(PageCommandGuard::class)->make() as $guard) {
            if (! $guard->allows($command, $user)) {
                throw new NotFoundHttpException();
            }
        }
    }

    /**
     * Back to the page with the notice, to the list when the action deleted the record the page showed, or to the page
     * of the record the action created.
     *
     * @param  class-string<Command>  $command
     * @param  Request  $request
     * @param  mixed  $result
     * @param  Option<string>  $notice
     * @return RedirectResponse
     */
    private function responseTo(
        string $command,
        Request $request,
        mixed $result,
        Option $notice = new None(),
    ): RedirectResponse {
        $opensRecord = self::createsRecord($command) || self::opensItsRecord($command);
        $opensCreated = $opensRecord && $result instanceof CreatedAddress;

        if ($opensCreated) {
            return $this->responder->redirectWithNotice($result->createdAddress(), $notice);
        }

        $target = $request->route('target');

        $deletesRecord = is_string($target) && self::deletesItsTarget($command);

        if ($deletesRecord) {
            return $this->responder->afterDelete($target, $notice);
        }

        return $this->responder->backWithNotice($notice);
    }

    /**
     * Whether the command deletes the record it targets, such as a project, and not a part of it, such as one of its
     * copies, or takes it away while its row stays.
     *
     * @param  class-string<Command>  $command
     * @return bool
     */
    private static function deletesItsTarget(string $command): bool
    {
        $reflector = Reflector::of($command);

        if ($reflector->inheritedAttributes(RemovesRecord::class) !== []) {
            return true;
        }

        foreach ($reflector->properties() as $property) {
            foreach ($property->findAttribute(Target::class) as $target) {
                return class_basename($command) === self::DELETE.class_basename($target->class).'Command';
            }
        }

        return false;
    }

    /**
     * Whether the command ends at the page of its record, as starting a draft and restoring a version do.
     */
    private static function opensItsRecord(string $command): bool
    {
        return Str::startsWith(class_basename($command), self::OPENING);
    }

    /**
     * Whether the command creates a record, by the action word its name starts with.
     */
    private static function createsRecord(string $command): bool
    {
        return str_starts_with(class_basename($command), self::CREATE);
    }

    /**
     * What the action did: the notice the action names, or else that of the record it made or changed; none for an action
     * that shows none.
     *
     * @param  string  $command
     * @param  mixed  $result
     * @param  Request  $request
     * @return Option<string>
     */
    private static function noticeOf(string $command, mixed $result, Request $request): Option
    {
        $named = Option::fromValue($request->string('notice')->toString());

        if ($named->isDefined()) {
            return $named->filterNot(static fn (string $notice): bool => $notice === ReaderActionAddress::QUIET['notice']);
        }

        if ($result instanceof CreatedNotice && self::createsRecord($command)) {
            return new Some($result->createdNotice());
        }

        return Option::when($result instanceof ActionNotice, static fn (): string => $result->actionNotice());
    }
}
