<?php

declare(strict_types=1);

namespace App\Engine\Updates\Console;

use App\Engine\Domains\Journal;
use App\Engine\Updates\Contracts\BuildValue;
use Illuminate\Console\Command;
use Override;

/**
 * Records each value of the build, once the code is in place.
 */
final class BuildValueRecorder extends Command
{
    /**
     * {@inheritDoc}
     */
    protected $signature = 'journal:record-build-values';

    /**
     * Names the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.updates.console.build_value_recorder.description'));
    }

    /**
     * Records them and gives success.
     */
    public function handle(Journal $journal): int
    {
        foreach ($journal->extensions()->implementing(BuildValue::class)->make() as $value) {
            $value->record();
        }

        return self::SUCCESS;
    }
}
