<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request for the page that lists the documents.
 */
#[Scoped]
class NotesDocumentsRequest extends TestNoteRequest {}
