<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\DriverImplementationsValidator;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Only the drivers know which drivers exist: no code outside app/Drivers, the tests and the drivers list of the
 * journal's config names the Claude or Codex driver, its namespace or any class of it. Everything else talks to an
 * AgentDriver.
 */
#[TimeLimit(seconds: 10, reason: 'It reads every PHP file of the application, the domains, the routes and the config.')]
final class DriverImplementationsTest extends TestCase
{
    private const string SAMPLE_NAMING = 'use App\Drivers\Claude\ClaudeDriver;';

    private const string SAMPLE_TERMINAL = 'use App\Drivers\Terminal\TerminalCodexDriver;';

    private const string SAMPLE_ABSTRACT = 'use App\Drivers\Contracts\AgentDriver;';

    public function test_no_code_outside_the_drivers_names_a_driver_implementation(): void
    {
        $this->assertNoResults(ArchitectureTester::findingsOf(DriverImplementationsValidator::class));
    }

    public function test_a_named_implementation_is_caught_and_the_driver_contract_is_not(): void
    {
        $this->assertSame(
            [true, true, false],
            [
                $this->isNamed(self::SAMPLE_NAMING),
                $this->isNamed(self::SAMPLE_TERMINAL),
                $this->isNamed(self::SAMPLE_ABSTRACT),
            ],
        );
    }

    private function isNamed(string $code): bool
    {
        $sample = ParsedFile::fromCode(base_path('app/Support/Sample.php'), $code);

        return new DriverImplementationsValidator()->collect($sample) !== [];
    }
}
