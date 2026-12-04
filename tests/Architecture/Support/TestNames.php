<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Drivers\Contracts\DriverAdapterRegistry;
use Illuminate\Support\Str;
use ReflectionClass;
use Tests\Architecture\Support\EntryPoints\RouteEntries;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Entries\Attributes\TestsHook;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\Attributes\TestsMiddleware;
use Tests\Support\Entries\Attributes\TestsRead;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Attributes\TestsState;
use Tests\Support\ScanCache\ScanCache;

final readonly class TestNames
{
    private const string TEST_SUFFIX = 'Test';

    /** @param array<string, string> $routes */
    private function __construct(private array $routes, private DriverAdapterRegistry $adapters) {}

    public static function forEntries(RouteEntries $entries, DriverAdapterRegistry $adapters): self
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
        $classesByFile = ScanCache::findingsInFolders(new ClassesDeclared(), $folders);
        $misnamed = [];

        foreach ($classesByFile as $file => $classes) {
            foreach ($classes as $class) {
                if (! class_exists($class) || ! $this->isMisnamed(new ReflectionClass($class), $file)) {
                    continue;
                }

                $relative = str_replace(base_path().'/', '', $file);
                $misnamed[$relative] = $class;
            }
        }

        asort($misnamed);

        return $misnamed;
    }

    /** @param ReflectionClass<object> $type */
    private function isMisnamed(ReflectionClass $type, string $file): bool
    {
        $name = $type->getShortName();
        $machinery = [];

        foreach ($type->getAttributes() as $attribute) {
            $entry = $attribute->newInstance();

            if ($entry instanceof TestsMachinery) {
                $machinery[] = class_basename($entry->subject);

                continue;
            }

            $expected = $this->expectedEntryName($entry);

            if ($expected !== null && ($name !== $expected || basename($file, '.php') !== $name)) {
                return true;
            }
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
