<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class RuleShowRequest extends RuleRequest {}
