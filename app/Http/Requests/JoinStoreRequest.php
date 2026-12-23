<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ChoosesPassword;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class JoinStoreRequest extends JoinRequest
{
    use ChoosesPassword;
}
