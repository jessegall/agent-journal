<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Symfony\Component\Finder\Finder;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Only the drivers know which drivers exist: no code outside app/Drivers, the tests and the drivers list of the
 * journal's config names the Claude or Codex driver, its namespace or any class of it. Everything else talks to an
 * AgentDriver.
 */
#[TimeLimit(seconds: 10, reason: 'It reads every PHP file of the application, the domains, the routes and the config.')]
final class DriverImplementationsTest extends TestCase
{
    private const string DRIVERS = 'app/Drivers/';

    /**
     * Where the drivers are registered: the journal's config lists them.
     */
    private const string REGISTRATION = 'config/journal.php';

    /**
     * The folders of the drivers whose classes no other code may name.
     */
    private const array IMPLEMENTATIONS = ['app/Drivers/Claude', 'app/Drivers/Codex', 'app/Drivers/Terminal'];

    private const array SEARCHED = ['app', 'domain', 'routes', 'config', 'bootstrap', 'database'];

    private const string SAMPLE_NAMING = 'use App\Drivers\Claude\ClaudeDriver;';

    private const string SAMPLE_TERMINAL = 'use App\Drivers\Terminal\TerminalCodexDriver;';

    private const string SAMPLE_ABSTRACT = 'use App\Drivers\Contracts\AgentDriver;';

    public function test_no_code_outside_the_drivers_names_a_driver_implementation(): void
    {
        $pattern = $this->implementationPattern();
        $found = [];

        foreach (Finder::create()->files()->name('*.php')->in(array_map(base_path(...), self::SEARCHED)) as $file) {
            $path = substr($file->getPathname(), strlen(base_path()) + 1);

            $isAllowed = str_starts_with($path, self::DRIVERS) || $path === self::REGISTRATION;

            if (! $isAllowed && preg_match($pattern, $file->getContents()) === 1) {
                $found[] = $path;
            }
        }

        $this->assertNoResults($found);
    }

    public function test_a_named_implementation_is_caught_and_the_driver_contract_is_not(): void
    {
        $pattern = $this->implementationPattern();

        $this->assertSame(
            [true, true, false],
            [
                preg_match($pattern, self::SAMPLE_NAMING) === 1,
                preg_match($pattern, self::SAMPLE_TERMINAL) === 1,
                preg_match($pattern, self::SAMPLE_ABSTRACT) === 1,
            ],
        );
    }

    /**
     * Any of the implementations' namespaces, or the short name of any class they declare.
     */
    private function implementationPattern(): string
    {
        $names = [];

        foreach (Finder::create()->files()->name('*.php')->in(array_map(base_path(...), self::IMPLEMENTATIONS)) as $file) {
            $names[] = $file->getBasename('.php');
        }

        return '~App\\\\Drivers\\\\(Claude|Codex|Terminal)\\\\|\\b('.implode('|', $names).')\\b~';
    }
}
