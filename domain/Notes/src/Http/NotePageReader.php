<?php

declare(strict_types=1);

namespace Domain\Notes\Http;

use App\Engine\Records\Contracts\ReloadSignalReader;
use App\Http\Support\ReaderDecorator;
use App\Http\Support\RecordPageReader;
use Domain\Notes\Http\Requests\NoteRequest;

/**
 * Gives the note selected at the current address.
 */
final readonly class NotePageReader extends RecordPageReader
{
    public function __construct(NoteRequest $request, ReloadSignalReader $signals, ReaderDecorator $decorator)
    {
        parent::__construct($request, $signals, $decorator);
    }
}
