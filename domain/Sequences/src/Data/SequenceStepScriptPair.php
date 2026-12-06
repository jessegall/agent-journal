<?php

declare(strict_types=1);

namespace Domain\Sequences\Data;

use App\Scripts\Data\ScriptSource;
use Spatie\LaravelData\Data;

final class SequenceStepScriptPair extends Data
{
    public function __construct(public readonly ScriptSource|null $condition, public readonly ScriptSource|null $action) {}

    public static function none(): self
    {
        return new self(null, null);
    }
}
