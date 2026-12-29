<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request of the page a role is made on.
 */
#[Scoped]
final class NotesRoleNewRequest extends TestNoteRequest {}
