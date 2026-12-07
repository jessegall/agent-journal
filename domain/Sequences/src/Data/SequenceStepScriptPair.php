<?php

declare(strict_types=1);

namespace Domain\Sequences\Data;

use Domain\Scripts\Data\ScriptSource;
use Spatie\LaravelData\Data;

final class SequenceStepScriptPair extends Data
{
    public function __construct(public readonly ScriptSource|null $condition = null, public readonly ScriptSource|null $action = null) {}
}
