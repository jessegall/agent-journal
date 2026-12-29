<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * What the requests about one role share.
 */
#[Scoped]
abstract class NotesRoleRequest extends TestNoteRequest
{
    /**
     * The id of the profile under the role.
     */
    public function role(): string
    {
        return (string) $this->route('role');
    }
}
