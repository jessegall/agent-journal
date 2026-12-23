<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request that repeats a test run of a script.
 */
#[Scoped]
final class ScriptTestRunRequest extends ScriptRunSelectionRequest {}
