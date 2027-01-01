<?php

declare(strict_types=1);

namespace App\Http\Console;

use Laravel\Wayfinder\GenerateCommand;
use Override;

/**
 * Generates TypeScript routes from model declarations.
 */
final class GenerateRoutes extends GenerateCommand
{
    #[Override]
    public function handle(): void
    {
        $this->input->setOption('skip-database', true);

        parent::handle();
    }
}
