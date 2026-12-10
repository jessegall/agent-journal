<?php

declare(strict_types=1);

namespace App\Data\Concerns;

use App\Data\Pipes\ReadModelComputedValue;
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
