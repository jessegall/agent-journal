<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Only the drivers know which drivers exist: no code outside app/Drivers and the drivers list of the journal's config
 * names the Claude, Codex or Terminal driver, its namespace or any class of it. Each fault is "line<TAB>fault"; the
 * line is the first one that names an implementation.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class DriverImplementationsValidator extends ArchitectureValidator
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

    private const array DEPTHS = ['*.php', '*/*.php', '*/*/*.php'];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'driver-implementations:1';
    }

    /**
     * @return list<string>
     */
    public function paths(): array
    {
        return array_map(base_path(...), self::SEARCHED);
    }

    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);
        $isAllowed = str_starts_with($path, self::DRIVERS) || $path === self::REGISTRATION;

        if ($isAllowed || self::regexMatch(self::implementationPattern(), $file->code) !== 1) {
            return [];
        }

        return ["{$path}\tnames a driver implementation"];
    }

    public function message(): string
    {
        return 'Talk to an AgentDriver instead of naming the Claude, Codex or Terminal driver.';
    }

    /**
     * Any of the implementations' namespaces, or the short name of any class they declare.
     */
    private static function implementationPattern(): string
    {
        $names = [];

        foreach (self::IMPLEMENTATIONS as $folder) {
            foreach (self::DEPTHS as $depth) {
                foreach (ParsedFile::filesMatching(base_path("{$folder}/{$depth}")) as $file) {
                    $names[] = basename($file, '.php');
                }
            }
        }

        return '~App\\\\Drivers\\\\(Claude|Codex|Terminal)\\\\|\\b('.implode('|', $names).')\\b~';
    }

    // ----------[ Tests ]----------

    /**
     * Only the drivers know which drivers exist: no code outside app/Drivers, the tests and the drivers list of the
     * journal's config names the Claude or Codex driver, its namespace or any class of it. Everything else talks to an
     * AgentDriver.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            private const string SAMPLE_NAMING = 'use App\Deprecated\Drivers\Claude\ClaudeDriver;';

            private const string SAMPLE_TERMINAL = 'use App\Deprecated\Drivers\Terminal\TerminalCodexDriver;';

            private const string SAMPLE_ABSTRACT = 'use App\Deprecated\Drivers\Contracts\AgentDriver;';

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
        };
    }
}
