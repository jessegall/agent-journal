<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Requests;

use App\Http\Requests\AccountRequest;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class AccountSignInRequest extends AccountRequest {}
