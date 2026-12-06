<?php

declare(strict_types=1);

namespace App\Data\Concerns;

use App\Data\Pipes\ReadModelComputedValue;
use Spatie\LaravelData\DataPipeline;

trait HydratesComputedModelValue
{
    public static function pipeline(): DataPipeline
    {
        return parent::pipeline()->firstThrough(ReadModelComputedValue::class);
    }
}
