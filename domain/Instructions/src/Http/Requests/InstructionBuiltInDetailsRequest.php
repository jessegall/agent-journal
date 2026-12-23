<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class InstructionBuiltInDetailsRequest extends InstructionRequest {}
