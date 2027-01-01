<?php

declare(strict_types=1);

namespace Tests\Support\ExtensionChanges;

use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Reads the surface of one version of the journal: its classes and its components, and who uses them.
 */
final class SurfaceReader
{
    private readonly PhpSurfaceReader $php;

    public function __construct(private readonly string $journal)
    {
        $this->php = new PhpSurfaceReader();
    }

    public function read(VersionFiles $version): Surface
    {
        $declarations = [];
        $users = [];
        $implementations = [];
        $extensionContracts = [];
        $screens = [];
        $aliases = self::aliasesIn($version->files[VersionFiles::ALIASES] ?? '{}');

        foreach ($version->files as $path => $code) {
            if (str_ends_with($path, '.php')) {
                $owner = $this->ownerOf($path);
                $read = $this->php->read($code, $owner);
                array_push($extensionContracts, ...$read['extensionContracts']);

                foreach ($read['names'] as $name) {
                    if (! self::isTest($path) || str_starts_with($name, 'Tests\\')) {
                        $users[$name][$owner] = true;
                    }
                }

                foreach (self::isDeclaring($path) ? $read['declarations'] : [] as $declaration) {
                    $declarations[$declaration->name] = $declaration;
                }

                if (str_starts_with($path, 'tests/Fixtures/Packages/') && ! str_contains($path, '/tests/')) {
                    array_push($implementations, ...$read['declarations']);
                }
            } elseif ($path !== VersionFiles::ALIASES && ! str_contains($path, '.test.') && ! str_ends_with($path, '.d.ts')) {
                $screens[$path] = $code;
            }
        }

        foreach ($this->screensIn($screens) as $path => $screen) {
            $owner = $this->ownerOf($path);
            $name = self::importOf($path, $aliases);

            foreach ($screen['imports'] as $import) {
                $used = self::resolved($import, $path, $screens, $aliases);

                if ($used !== '') {
                    $users[self::importOf($used, $aliases)][$owner] = true;
                }
            }

            if ($name !== '') {
                $declarations[$name] = $this->componentOf($name, $path, $owner, $screen['members']);
            }
        }

        return new Surface($declarations, $users, $implementations, array_values(array_unique($extensionContracts)));
    }

    /**
     * @param  string  $name
     * @param  string  $path
     * @param  string  $owner
     * @param  list<array{name: string, signature: string, isDemanded: bool, union?: list<string>, isOptional?: bool}>  $members
     * @return Declaration
     */
    private function componentOf(string $name, string $path, string $owner, array $members): Declaration
    {
        $named = [];

        foreach ($members as $member) {
            $named[$member['name']] = new Member(
                $member['name'],
                $member['signature'],
                $member['signature'],
                isDemanded: $member['isDemanded'],
                union: $member['union'] ?? [],
                isOptional: $member['isOptional'] ?? false,
            );
        }

        $type = str_ends_with($path, '.vue') ? 'component' : 'module';

        return new Declaration($name, $type, [], $named, $owner);
    }

    /**
     * @param  array<string, string>  $screens
     * @return array<string, array{members: list<array{name: string, signature: string, isDemanded: bool, union?: list<string>, isOptional?: bool}>, imports: list<string>}>
     */
    private function screensIn(array $screens): array
    {
        if ($screens === []) {
            return [];
        }

        $lines = '';

        foreach ($screens as $path => $code) {
            $lines .= json_encode([$path, $code], JSON_THROW_ON_ERROR)."\n";
        }

        $command = ['node', '--experimental-strip-types', 'tools/extension-changes-components.ts'];
        $process = new Process($command, $this->journal, input: $lines);

        $process->setTimeout(null);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('The components could not be read: '.trim($process->getErrorOutput()));
        }

        $read = array_map(
            static fn (string $line): array => json_decode($line, true, flags: JSON_THROW_ON_ERROR),
            explode("\n", trim($process->getOutput())),
        );

        return array_combine(array_keys($screens), $read);
    }

    /**
     * The domain or package of the file, or app or tests for the base.
     */
    private function ownerOf(string $path): string
    {
        $parts = explode('/', $path);

        return match (true) {
            $parts[0] === 'domain' => $parts[1] === 'Core' ? $parts[2] : $parts[1],
            str_starts_with($path, 'tests/Fixtures/Packages/') => $parts[3],
            $parts[0] === 'tests' => 'tests',
            default => 'app',
        };
    }

    /**
     * Whether the file declares classes of the journal: not a test of a domain and not an example package.
     */
    private static function isDeclaring(string $path): bool
    {
        return ! str_starts_with($path, 'tests/Fixtures/') && ! self::isTest($path);
    }

    private static function isTest(string $path): bool
    {
        return str_starts_with($path, 'domain/') && str_contains($path, '/tests/');
    }

    /**
     * The folder of each import alias, by the alias, the longest folder first.
     *
     * @return array<string, string>
     */
    private static function aliasesIn(string $configuration): array
    {
        $paths = json_decode($configuration, true, flags: JSON_THROW_ON_ERROR)['compilerOptions']['paths'] ?? [];
        $aliases = [];

        foreach ($paths as $alias => [$target]) {
            if (str_ends_with($alias, '/*')) {
                $aliases[substr($alias, 0, -1)] = substr($target, 2, -1);
            }
        }

        uasort($aliases, static fn (string $one, string $other): int => strlen($other) <=> strlen($one));

        return $aliases;
    }

    /**
     * How other code imports the file of the journal; empty for a file that is not imported by such a path.
     *
     * @param  string  $path
     * @param  array<string, string>  $aliases
     * @return string
     */
    private static function importOf(string $path, array $aliases): string
    {
        foreach ($aliases as $alias => $folder) {
            if (str_starts_with($path, $folder)) {
                return $alias.substr($path, strlen($folder));
            }
        }

        $parts = explode('/', $path);
        $at = array_search('resources', $parts, true);

        if ($parts[0] !== 'domain' || $at === false) {
            return '';
        }

        return '@domain/'.Str::kebab($parts[$at - 1]).'/'.implode('/', array_slice($parts, $at + 2));
    }

    /**
     * The path of the file an import names, empty for a library.
     *
     * @param  string  $import
     * @param  string  $from
     * @param  array<string, string>  $screens
     * @param  array<string, string>  $aliases
     * @return string
     */
    private static function resolved(string $import, string $from, array $screens, array $aliases): string
    {
        $target = str_starts_with($import, '.') ? self::relative(dirname($from), $import) : '';

        foreach ($aliases as $alias => $folder) {
            if (str_starts_with($import, $alias)) {
                $target = $folder.substr($import, strlen($alias));

                break;
            }
        }

        if ($target === '') {
            return '';
        }

        $candidates = [$target, "{$target}.ts", "{$target}.vue", "{$target}/index.ts"];

        return array_find($candidates, static fn (string $path): bool => isset($screens[$path])) ?? '';
    }

    private static function relative(string $folder, string $import): string
    {
        $parts = explode('/', $folder);

        foreach (explode('/', $import) as $part) {
            if ($part === '..') {
                array_pop($parts);
            } elseif ($part !== '.') {
                $parts[] = $part;
            }
        }

        return implode('/', $parts);
    }
}
