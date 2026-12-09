<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Drivers\Contracts\DriverAdapterRegistry;
use App\Support\Reflection\Reflector;
use Illuminate\Support\Str;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\EntryPoints\RouteEntryList;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Entries\Attributes\TestsHook;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\Attributes\TestsMiddleware;
use Tests\Support\Entries\Attributes\TestsRead;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Attributes\TestsState;
use Tests\Support\Entries\Contracts\NamesEntry;

final readonly class TestNameScan
{
    private const string TEST_SUFFIX = 'Test';

    /** @param array<string, string> $routes */
    private function __construct(private array $routes, private DriverAdapterRegistry $adapters) {}

    public static function forEntries(RouteEntryList $entries, DriverAdapterRegistry $adapters): self
    {
        $routes = [];

        foreach ($entries->methods() as $method) {
            $routes[$method->entryName()] = $method->testClass();
        }

        return new self($routes, $adapters);
    }

    /**
     * @param  list<string>  $folders
     * @return array<string, string> full test names keyed by their file
     */
    public function misnamedIn(array $folders): array
    {
        $classesByFile = ArchitectureTester::findingsInFolders(ClassesDeclared::class, $folders);
        $misnamed = [];

        foreach ($classesByFile as $file => $classes) {
            foreach ($classes as $class) {
                if (! Reflector::isExistingClass($class) || ! $this->isMisnamed(Reflector::of($class), $file)) {
                    continue;
                }

                $relative = str_replace(base_path().'/', '', $file);
                $misnamed[$relative] = $class;
            }
        }

        asort($misnamed);

        return $misnamed;
    }

    /** @param Reflector<object> $type */
    private function isMisnamed(Reflector $type, string $file): bool
    {
        $name = $type->shortName();

        foreach ($type->attributesImplementing(NamesEntry::class) as $entry) {
            $expected = $this->expectedEntryName($entry);

            if ($expected !== null && ($name !== $expected || basename($file, '.php') !== $name)) {
                return true;
            }
        }

        $machinery = [];

        foreach ($type->attributes(TestsMachinery::class) as $entry) {
            $machinery[] = class_basename($entry->subject);
        }

        if ($machinery === []) {
            return false;
        }

        return basename($file, '.php') !== $name
            || ! str_ends_with($name, self::TEST_SUFFIX)
            || ! array_any($machinery, fn (string $subject): bool => str_starts_with($name, $subject));
    }

    private function expectedEntryName(object $entry): string|null
    {
        return match (true) {
            $entry instanceof TestsCommand => Str::replaceEnd('Command', '', class_basename($entry->command))
                .self::TEST_SUFFIX,
            $entry instanceof TestsState, $entry instanceof TestsRead,
            $entry instanceof TestsMiddleware, $entry instanceof TestsMcpTool => class_basename($entry->entryName())
                .self::TEST_SUFFIX,
            $entry instanceof TestsRoute => $this->routes[$entry->entryName()] ?? null,
            $entry instanceof TestsHook => $this->hookTestName($entry),
            default => null,
        };
    }

    private function hookTestName(TestsHook $hook): string|null
    {
        if (! $this->adapters->supports($hook->protocol)) {
            return null;
        }

        return class_basename($this->adapters->for($hook->protocol)).$hook->moment->name.self::TEST_SUFFIX;
    }
}
