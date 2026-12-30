<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use stdClass;

/**
 * The composer.json of the extension a package tree holds, and the folders its namespaces stand in.
 */
final readonly class PackageManifest
{
    /**
     * The folder of an extension's tests, which its namespace Tests\ stands for without being declared.
     */
    private const string TESTS = 'tests/';

    /**
     * The parts of composer.json that declare namespaces.
     */
    private const array AUTOLOADS = ['autoload', 'autoload-dev'];

    private function __construct(private TreeFile $file, private stdClass $data) {}

    /**
     * The manifest of the extension the tree holds, as the steps left it.
     */
    public static function of(CodebaseTree $tree): self
    {
        $file = $tree->textFile($tree->root().'/composer.json');
        $data = json_decode($file->committedCode(), flags: JSON_THROW_ON_ERROR);

        return new self($file, $data);
    }

    /**
     * The path of a class's file from the root of the extension; none for a class outside its namespaces.
     *
     * @param  string  $class
     * @return Option<string>
     */
    public function pathOf(string $class): Option
    {
        $longest = 0;
        $best = new None();

        foreach ($this->folders() as $prefix => $folder) {
            if (str_starts_with($class, $prefix) && strlen($prefix) > $longest) {
                $longest = strlen($prefix);
                $rest = str_replace('\\', '/', substr($class, strlen($prefix)));
                $best = new Some(self::folderOf($folder).$rest.'.php');
            }
        }

        return $best;
    }

    /**
     * The folder composer.json declares for the namespace prefix; none when it declares none.
     *
     * @param  string  $prefix
     * @return Option<string>
     */
    public function folderDeclaredFor(string $prefix): Option
    {
        return Option::fromValue($this->declared()[$prefix] ?? null);
    }

    /**
     * The declared prefixes that start with the namespace, with their folders.
     *
     * @param  string  $namespace
     * @return array<string, string>
     */
    public function declaredStartingWith(string $namespace): array
    {
        return array_filter(
            $this->declared(),
            static fn (string $prefix): bool => str_starts_with($prefix, $namespace),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * Declares the folder of a namespace prefix in the part of composer.json that has it, or else in autoload-dev for
     * tests and in autoload for the rest.
     */
    public function declare(string $prefix, string $folder): void
    {
        $holding = array_find(
            self::AUTOLOADS,
            fn (string $section): bool => isset($this->data->{$section}->{'psr-4'}->{$prefix}),
        );

        $section = $holding ?? (str_ends_with($prefix, '\\Tests\\') ? 'autoload-dev' : 'autoload');

        $this->data->{$section} ??= new stdClass();

        $this->data->{$section}->{'psr-4'} ??= new stdClass();
        $this->data->{$section}->{'psr-4'}->{$prefix} = $folder;

        $this->write();
    }

    /**
     * Declares the tests of a new namespace where composer.json declared those of the old one.
     */
    public function declareTestsAsFor(string $old, string $new): void
    {
        foreach (self::AUTOLOADS as $section) {
            $folder = $this->data->{$section}->{'psr-4'}->{"{$old}Tests\\"} ?? null;

            if ($folder !== null) {
                $this->data->{$section}->{'psr-4'}->{"{$new}Tests\\"} = $folder;

                $this->write();
            }
        }
    }

    /**
     * Takes a namespace whose classes all moved out of composer.json, the one of its tests included.
     */
    public function forgetNamespace(string $namespace): void
    {
        foreach (self::AUTOLOADS as $section) {
            foreach ([$namespace, "{$namespace}Tests\\"] as $prefix) {
                if (isset($this->data->{$section}->{'psr-4'}->{$prefix})) {
                    unset($this->data->{$section}->{'psr-4'}->{$prefix});

                    $this->write();
                }
            }
        }
    }

    /**
     * The declared prefixes with their folders.
     *
     * @return array<string, string>
     */
    private function declared(): array
    {
        $folders = [];

        foreach (self::AUTOLOADS as $section) {
            $folders += (array) ($this->data->{$section}->{'psr-4'} ?? []);
        }

        return array_map(static fn (string|array $folder): string => ((array) $folder)[0], $folders);
    }

    /**
     * The declared prefixes, and the tests of each domain among them.
     *
     * @return array<string, string>
     */
    private function folders(): array
    {
        $folders = $this->declared();

        foreach ($folders as $prefix => $folder) {
            if (str_starts_with($prefix, 'Domain\\') && substr_count($prefix, '\\') === 2) {
                $folders["{$prefix}Tests\\"] ??= self::TESTS;
            }

            // The tests of a domain of an extension of several stand beside its src/.
            if (str_starts_with(self::folderOf($folder), 'domain/')) {
                $folders["{$prefix}Tests\\"] ??= preg_replace('~src/$~', self::TESTS, self::folderOf($folder));
            }
        }

        return $folders;
    }

    /**
     * The folder with one slash at its end; empty for the root.
     */
    private static function folderOf(string $folder): string
    {
        return ltrim(trim($folder, '/').'/', '/');
    }

    /**
     * @return void
     */
    private function write(): void
    {
        $code = json_encode($this->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $this->file->rewriteText("{$code}\n");
    }
}
