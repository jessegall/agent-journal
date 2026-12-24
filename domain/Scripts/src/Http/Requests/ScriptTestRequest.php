<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class ScriptTestRequest extends ScriptRunSelectionRequest {}
