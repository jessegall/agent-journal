<?php

declare(strict_types=1);

namespace App\Engine\Data;

use App\Engine\Data\Pipes\FillMethodValueDataPipe;
use App\Engine\Data\Pipes\NullOptionDataPipe;
use Override;
use Spatie\LaravelData\DataPipeline;
use Spatie\LaravelData\DataPipes\CastPropertiesDataPipe;
use Spatie\LaravelData\DataPipes\DefaultValuesDataPipe;
use Spatie\LaravelData\DataPipes\FillRouteParameterPropertiesDataPipe;
use Spatie\LaravelData\DataPipes\InjectPropertyValuesPipe;
use Spatie\LaravelData\DataPipes\MapPropertiesDataPipe;
use Spatie\LaravelData\Resource;

/**
 * The base of every Resource of the journal: the Data that stands for a model, made by the model alone.
 */
abstract class JournalResource extends Resource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function pipeline(): DataPipeline
    {
        return DataPipeline::create()
            ->into(static::class)
            ->through(MapPropertiesDataPipe::class)
            ->through(FillRouteParameterPropertiesDataPipe::class)
            ->through(InjectPropertyValuesPipe::class)
            ->through(FillMethodValueDataPipe::class)
            ->through(DefaultValuesDataPipe::class)
            ->through(CastPropertiesDataPipe::class)
            ->through(NullOptionDataPipe::class);
    }
}
