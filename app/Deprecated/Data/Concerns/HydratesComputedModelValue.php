<?php

declare(strict_types=1);

namespace App\Deprecated\Data\Concerns;

use App\Deprecated\Data\Pipes\ReadModelComputedValue;
use Spatie\LaravelData\Contracts\BaseData;
use Spatie\LaravelData\DataPipeline;

/** @phpstan-require-implements BaseData 
 * @deprecated
 */
trait HydratesComputedModelValue
{
    public static function pipeline(): DataPipeline
    {
        return parent::pipeline()->firstThrough(ReadModelComputedValue::class);
    }
}
