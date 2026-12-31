<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Contracts\RequiresPassword;
use Illuminate\Container\Attributes\Scoped;
use Override;

#[Scoped]
final class UserDeleteRequest extends UserRequest implements RequiresPassword
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function confirmedAction(): string
    {
        return __('core.requests.users.delete', ['name' => $this->userName()]);
    }
}
