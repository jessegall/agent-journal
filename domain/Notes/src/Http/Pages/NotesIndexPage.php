<?php

declare(strict_types=1);

namespace Domain\Notes\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Notes\Http\Layouts\NotesPageLayout;
use Domain\Notes\Http\Requests\NoteIndexRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of notes alone.
 */
#[TypeScript]
#[Route('/notes', 'notes.index')]
#[PageRequest(NoteIndexRequest::class)]
final class NotesIndexPage extends NotesPageLayout {}
