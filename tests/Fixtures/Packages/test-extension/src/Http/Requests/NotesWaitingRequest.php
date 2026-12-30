<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Requests;

use App\Engine\Records\RecordReference;
use Illuminate\Container\Attributes\Scoped;

/**
 * The request for the page that decides on two waiting records.
 */
#[Scoped]
final class NotesWaitingRequest extends TestNoteRequest
{
    /**
     * The record the address names first.
     */
    public function first(): RecordReference
    {
        return RecordReference::fromText((string) $this->route('first'));
    }

    /**
     * The record the address names second.
     */
    public function second(): RecordReference
    {
        return RecordReference::fromText((string) $this->route('second'));
    }
}
