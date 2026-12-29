<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request for the extension's list of notes.
 */
#[Scoped]
final class NotesIndexRequest extends TestNoteRequest {}
