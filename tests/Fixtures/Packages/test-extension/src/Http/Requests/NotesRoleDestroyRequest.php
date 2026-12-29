<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request that deletes a role.
 */
#[Scoped]
final class NotesRoleDestroyRequest extends NotesRoleRequest {}
