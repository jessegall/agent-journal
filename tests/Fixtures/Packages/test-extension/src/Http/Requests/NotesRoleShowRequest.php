<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request of the page of one role.
 */
#[Scoped]
final class NotesRoleShowRequest extends NotesRoleRequest {}
