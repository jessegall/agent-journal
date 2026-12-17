<?php

declare(strict_types=1);

namespace App\Engine\Data;

use App\Engine\Data\Pipes\NullOptionDataPipe;
use Override;
use Spatie\LaravelData\DataPipeline;
use Spatie\LaravelData\Dto;

/**
 * The base of every Dto of the journal: values that come in and never leave the server, built with ::from(), an MCP
 * tool request included.
 */
abstract class JournalDto extends Dto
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
