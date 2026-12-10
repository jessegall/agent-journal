<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Bus;

use App\Deprecated\Console\Commands\CommandTypesCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

#[TestsMachinery(CommandTypesCommand::class)]
final class CommandTypesCommandTest extends TestCase
{
    public function test_every_command_declares_the_result_its_handler_gives(): void
    {
        $this->artisan('commands:types', ['--check' => true])->assertSuccessful();
    }
}
