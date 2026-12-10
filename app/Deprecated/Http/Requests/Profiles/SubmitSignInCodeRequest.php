<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Profiles;

use App\Deprecated\Accounts\Dtos\SignInCode;
use App\Deprecated\Http\Requests\DataFormRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The code the owner typed for the sign-in the route names; the sign-in's own rules check it, and a repeat of one code
 * is known by the request key the Idempotency-Key header gives.
 *
 * @extends DataFormRequest<SignInCode>
 *
 * @deprecated
 */
#[Scoped]
final class SubmitSignInCodeRequest extends DataFormRequest
{
    protected function dataClass(): string
    {
        return SignInCode::class;
    }
}
