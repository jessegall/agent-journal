<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

#[Scoped]
class UserRequest extends FormRequest
{
    /**
     * The name of the user in the address.
     */
    protected function userName(): string
    {
        $user = $this->route('user');

        if (! $user instanceof User) {
            throw new NotFoundHttpException();
        }

        return $user->name;
    }
}
