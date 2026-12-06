<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;

final class LoadFixture extends Command
{
    protected $signature = 'fixture:load';

    public function handle(): void {}
}
