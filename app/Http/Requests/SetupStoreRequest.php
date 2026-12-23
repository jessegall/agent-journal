<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ChoosesPassword;
use App\Http\Requests\Setup\SetupStepRequest;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class SetupStoreRequest extends SetupStepRequest
{
    use ChoosesPassword;
}
