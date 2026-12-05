<?php

declare(strict_types=1);

namespace Tests\Fixtures\ThinControllers\Http\Controllers;

/**
 * A thin action, one that decides, and one that runs two commands.
 */
final readonly class NoteController
{
    public function store(NoteRequest $request, NoteTargetResolver $target, CommandBus $commands): Redirect
    {
        $commands->run(new SaveNote($target->resolve(), $request->text()));

        return new Redirect('/notes');
    }

    public function seal(NoteRequest $request, CommandBus $commands): Redirect
    {
        if ($request->text() === '') {
            throw new NoteEmpty();
        }

        return new Redirect('/notes');
    }

    public function move(NoteRequest $request, CommandBus $commands): Redirect
    {
        $commands->run(new SaveNote($request->text()));
        $commands->run(new MoveNote($request->text()));

        return new Redirect('/notes');
    }
}
