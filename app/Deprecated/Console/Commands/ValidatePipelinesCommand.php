<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Bus\Pipelines\Support\PipelineValidator;
use Illuminate\Console\Command;

/**
 * @deprecated
 */
final class ValidatePipelinesCommand extends Command
{
    protected $signature = 'journal:pipelines';

    protected $description = 'Check that every pipeline\'s steps chain from its input to its output, without running them';

    public function handle(PipelineValidator $validator): int
    {
        $pipelines = $validator->pipelines();
        $faults = $validator->faultsOf($pipelines);

        foreach ($faults as $fault) {
            $this->error($fault);
        }

        if ($this->hasFaults($faults)) {
            return self::FAILURE;
        }

        $this->line(count($pipelines).' pipelines chain from their input to their output.');

        return self::SUCCESS;
    }

    /**
     * @phpstan-assert-if-true !array{} $faults
     */
    private function hasFaults(mixed $faults): bool
    {
        return $faults !== [];
    }
}
