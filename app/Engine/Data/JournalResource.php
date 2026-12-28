<?php

declare(strict_types=1);

namespace App\Engine\Data;

use App\Engine\Data\Pipes\FillMethodValueDataPipe;
use App\Engine\Data\Pipes\NullOptionDataPipe;
use Illuminate\Database\Eloquent\Model;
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
     * The resource of what is given; of a model straight from the values its casts give.
     *
     * @param  mixed  ...$payloads
     * @return static
     */
    #[Override]
    public static function from(mixed ...$payloads): static
    {
        $payload = $payloads[0] ?? null;

        if (count($payloads) === 1 && $payload instanceof Model) {
            foreach (ModelResourceFactory::make(static::class, $payload) as $resource) {
                return $resource;
            }
        }

        return parent::from(...$payloads);
    }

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
