<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use App\Drivers\Contracts\AgentDriver;
use App\Drivers\Contracts\DriverAdapter;
use App\Drivers\Contracts\DriverAdapterRegistry as DriverAdapterRegistryContract;
use App\Support\Reflection\Reflector;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ComparedValueScan;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * No code outside a driver's own folder asks which driver it runs on: no driver's key, label or hook protocol, and no
 * class of a driver's own folder, is compared with a value, matched or tested with instanceof. What differs between
 * drivers is declared by each driver and asked of it.
 */
#[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
final class DriverIdentityQuestionsTest extends TestCase
{
    // Making the registered drivers and their adapters reads the settings they start from.
    use RefreshHookDatabase;

    private const string HOW_TO_FIX = "Ask the driver for what differs instead of checking which driver it is:\n";

    private const string FIXTURES = 'tests/Fixtures/DriverChecks';

    public function test_no_code_validations_which_driver_it_runs_on(): void
    {
        $this->assertNoResults($this->validatesIn([app_path(), ...DomainFileReader::domainCode()]), self::HOW_TO_FIX);
    }

    public function test_a_validation_by_label_key_or_class_is_found_and_matching_two_records_passes(): void
    {
        $fixture = self::FIXTURES.'/Greeting.php';

        $this->assertSame(["{$fixture}:18", "{$fixture}:24", "{$fixture}:31"], $this->validatesIn([base_path(self::FIXTURES)]));
    }

    /**
     * Each place in the folders that compares a value with a driver's identity, as path:line.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function validatesIn(array $folders): array
    {
        [$names, $namespaces] = $this->driverIdentities();
        $validations = [];

        foreach (ArchitectureTester::findingsInFolders(ComparedValueScan::class, $folders) as $path => $values) {
            $isSameFolder = array_any($namespaces, fn (string $folder, string $namespace) => str_starts_with($path, $folder.'/'));

            foreach ($isSameFolder ? [] : $values as $compared) {
                $namesDriver = in_array($compared['value'], $names, true)
                    || array_any(array_keys($namespaces), fn (string $namespace) => str_starts_with($compared['value'], $namespace.'\\'));

                if ($namesDriver) {
                    $validations[] = substr($path, strlen(base_path()) + 1).':'.$compared['line'];
                }
            }
        }

        return $validations;
    }

    /**
     * Every registered driver's key, label and hook protocol, and the folder of each driver's and adapter's namespace.
     *
     * @return array{list<string>, array<string, string>}
     */
    private function driverIdentities(): array
    {
        $names = [];
        $namespaces = [];
        $classes = [];

        foreach ([...config('journal.drivers'), ...config('journal.terminal_drivers')] as $driverClass) {
            $driver = $this->app->make($driverClass);
            $this->assertInstanceOf(AgentDriver::class, $driver);
            $names = [...$names, $driver->key()->key, $driver->label()];
            $classes[] = $driver::class;
        }

        foreach ($this->app->make(DriverAdapterRegistryContract::class)->all() as $adapter) {
            $this->assertInstanceOf(DriverAdapter::class, $adapter);
            $names = [...$names, $adapter::hookProtocol(), $adapter->capabilities()->driver];
            $classes[] = $adapter::class;
        }

        foreach ($classes as $class) {
            $reflection = Reflector::of($class);
            $namespaces[$reflection->namespaceName()] = dirname($reflection->fileName()->get());
        }

        return [array_values(array_unique($names)), $namespaces];
    }
}
