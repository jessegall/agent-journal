<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Requests;

use App\Http\Requests\Setup\SetupStepRequest;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class SetupAccountsRequest extends SetupStepRequest {}
