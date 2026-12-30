<?php

declare(strict_types=1);

namespace Domain\Notes\Http;

use App\Http\Support\RecordPageReader;
use App\Http\Support\RecordPartReader;
use Domain\Notes\Http\Requests\NoteRequest;

/**
 * Gives the note selected at the current address.
 */
final readonly class NotePageReader extends RecordPageReader
{
    public function __construct(NoteRequest $request, RecordPartReader $parts)
    {
        parent::__construct($request, $parts);
    }
}
