<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus;

use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Files\SkipFlagsFile;

#[Tests(SkipFlagsFile::class)]
final class SkipFlagsFileTest extends EngineTestCase
{
    public function test_the_file_holds_the_skip_flag_of_every_provider_that_has_one(): void
    {
        $lines = explode("\n", trim($this->app->make(SkipFlagsFile::class)->contents()));

        foreach ($this->app->make(AccountProviderRegistry::class)->all() as $provider) {
            foreach ($provider->skipPermissionsFlag() as $flag) {
                $this->assertContains($flag, $lines);
            }
        }

        $this->assertCount(2, $lines);
    }
}
