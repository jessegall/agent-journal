<?php

declare(strict_types=1);

namespace Tests\Fixtures\HttpServiceQueries\Http\Controllers;

use App\Bus\CommandBus;
use App\Notes\NoteDirectory;
use App\Notes\Models\Note;
use App\Notes\NoteMailer;
use Tests\Fixtures\HttpServiceQueries\Http\Requests\NoteRequest;

final readonly class NoteController
{
    public function __construct(
        private NoteRequest $request,
        private NoteDirectory $notes,
        private NoteMailer $mailer,
        private CommandBus $bus,
    ) {}

    public function show(): string
    {
        $this->mailer->send($this->request->noteId());
        $this->bus->dispatch(new SendNote($this->request->noteId()));

        return $this->notes->titleOf($this->request->noteId());
    }

    public function edit(): Note
    {
        return Note::findRequired($this->request->noteId());
    }
}

final class NoteTitleResolver extends Resolver
{
    public function __construct(private NoteRequest $request, private NoteDirectory $notes) {}

    public function resolve(): string
    {
        return $this->notes->titleOf($this->request->noteId());
    }
}
