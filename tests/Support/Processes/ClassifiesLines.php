<?php

declare(strict_types=1);

namespace Tests\Support\Processes;

use App\Bus\Contracts\CommandClassifier;
use App\CommandRules\Data\Classification;
use App\Processes\Data\ExecutionContext;
use App\Processes\Enums\ShellDialect;
use App\Support\Syntax\TreeParser;

/**
 * Classifies a bash line as the runner would in the project folder.
 */
trait ClassifiesLines
{
    private function classify(string $line): Classification
    {
        $tree = $this->app->make(TreeParser::class)->parse($line, ShellDialect::Bash);

        return $this->app->make(CommandClassifier::class)->classify(
            $tree,
            new ExecutionContext(ShellDialect::Bash, base_path(), base_path()),
        );
    }
}
