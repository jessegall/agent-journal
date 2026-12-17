<?php

declare(strict_types=1);

namespace App\Engine\Data;

use App\Engine\Data\Pipes\NullOptionDataPipe;
use Override;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataPipeline;

/**
 * The base of every Data class of the journal: values that leave the server or are stored, built with ::from(), an
 * MCP tool request included.
 */
abstract class JournalData extends Data
{
    use ConstructsFromTools;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function pipeline(): DataPipeline
    {
        return parent::pipeline()->through(NullOptionDataPipe::class);
    }
}
