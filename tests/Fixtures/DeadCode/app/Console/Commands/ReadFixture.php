<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;

final class ReadFixture extends Command
{
    protected $signature = 'fixture:read';

    public function handle(): void {}
}
