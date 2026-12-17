<?php

declare(strict_types=1);

namespace App\Engine\Data;

use App\Engine\Data\Pipes\NullOptionDataPipe;
use Override;
use Spatie\LaravelData\DataPipeline;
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
        return parent::pipeline()->through(NullOptionDataPipe::class);
    }
}
