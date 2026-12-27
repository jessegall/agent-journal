<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Files;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use Domain\Terminals\Files\SkipFlagsFile;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SkipFlagsFile::class)]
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
