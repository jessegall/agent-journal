<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Contracts\RequiresPassword;
use Illuminate\Container\Attributes\Scoped;
use Override;

#[Scoped]
final class UserRoleRequest extends UserRequest implements RequiresPassword
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function confirmedAction(): string
    {
        $role = $this->boolean('owner') ? 'make_owner' : 'make_member';

        return __("core.requests.users.{$role}", ['name' => $this->userName()]);
    }
}
