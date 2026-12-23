<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Http\Requests\HookRequest;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class TakeTerminalProcessWorkLegacyRequest extends HookRequest {}
