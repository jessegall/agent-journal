<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\NamesUsedAnywhere;
use Tests\Architecture\Support\NameUse;
use Tests\Architecture\Support\ProjectRootList;
use Tests\Architecture\Support\TypesDeclared;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A core class only one domain uses lives in that domain: each file of core and of the domains keeps the types it
 * declares and the names it uses, and the files together say which domain alone uses a core class. A finding is the
 * core class and the domain that uses it.
 *
 * @phpstan-type Kept array{role: string, domain: string, declared: list<string>, used: list<string>}
 *
 * @extends ArchitectureValidator<Kept>
 */
final readonly class CoreCodeOfOneDomainValidator extends ArchitectureValidator
{
    private const array CORE_FOLDERS = ['app', 'routes', 'bootstrap', 'config', 'database'];

    private const array DOMAIN_FOLDERS = ['src', 'routes', 'database'];

    private string $root;

    private ProjectRootList $roots;

    // ----------[ Rule ]----------

    /**
     * @param  string|null  $root  the project folder to judge, the project itself when none is given
     */
    public function __construct(string|null $root = null)
    {
        $this->root = $root ?? base_path();
        $this->roots = ProjectRootList::fromComposer(base_path('composer.json'));
    }

    public function key(): string
    {
        return 'core-code-of-one-domain:1-'.sha1($this->root.serialize($this->roots->namespaces));
    }

    public function paths(): array
    {
        $folders = [...self::CORE_FOLDERS, 'domain'];

        return array_map(fn (string $folder) => "{$this->root}/{$folder}", $folders);
    }

    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/TypesDeclared.php'),
            base_path('tests/Architecture/Support/NamesUsedAnywhere.php'),
        ];
    }

    public function collect(ParsedFile $file): array
    {
        $relative = substr($file->path, strlen($this->root) + 1);
        $parts = explode('/', $relative);
        $isCore = in_array($parts[0], self::CORE_FOLDERS, true);
        $isDomain = $parts[0] === 'domain' && in_array($parts[2] ?? '', self::DOMAIN_FOLDERS, true);

        if (! $isCore && ! $isDomain) {
            return [];
        }

        $declared = $parts[0] === 'app' ? $this->declaredIn($file) : [];

        return [
            [
                'role' => $isCore ? 'core' : 'domain',
                'domain' => $isDomain ? $parts[1] : '',
                'declared' => $declared,
                'used' => $this->usedIn($file),
            ],
        ];
    }

    /**
     * Each core class and the domain that alone uses it, in the order of the class names.
     *
     * @param  array<string, list<Kept>>  $facts
     * @return list<array{class: string, domain: string}>
     */
    public function validate(array $facts): array
    {
        $declaredIn = [];

        foreach ($facts as $path => $kept) {
            foreach ($kept as $fact) {
                foreach ($fact['declared'] as $class) {
                    $declaredIn[$class] = $path;
                }
            }
        }

        foreach ($facts as $path => $kept) {
            foreach ($kept as $fact) {
                $declaredIn = $this->withoutUsedByCore($declaredIn, $path, $fact);
            }
        }

        $domainsOf = $this->domainsUsing($declaredIn, $facts);
        ksort($domainsOf);
        $single = array_filter($domainsOf, fn (array $domains) => count($domains) === 1);

        return array_values(array_map(
            fn (string $class, array $domains) => ['class' => $class, 'domain' => array_key_first($domains)],
            array_keys($single),
            $single,
        ));
    }

    public function message(): string
    {
        return 'Move each into its domain: php tools/refactor core-classes-into-their-domains --apply';
    }

    /**
     * @param  array<string, string>  $declaredIn
     * @param  Kept  $fact
     * @return array<string, string>
     */
    private function withoutUsedByCore(array $declaredIn, string $path, array $fact): array
    {
        if ($fact['role'] !== 'core') {
            return $declaredIn;
        }

        foreach ($fact['used'] as $name) {
            if (isset($declaredIn[$name]) && $declaredIn[$name] !== $path) {
                unset($declaredIn[$name]);
            }
        }

        return $declaredIn;
    }

    /**
     * @param  array<string, string>  $declaredIn
     * @param  array<string, list<Kept>>  $facts
     * @return array<string, array<string, true>>
     */
    private function domainsUsing(array $declaredIn, array $facts): array
    {
        $domainsOf = [];

        foreach ($facts as $kept) {
            foreach ($kept as $fact) {
                $used = $fact['role'] === 'domain' ? $fact['used'] : [];

                foreach (array_filter($used, fn (string $name) => isset($declaredIn[$name])) as $name) {
                    $domainsOf[$name][$fact['domain']] = true;
                }
            }
        }

        return $domainsOf;
    }

    /**
     * @return list<string>
     */
    private function declaredIn(ParsedFile $file): array
    {
        $types = new TypesDeclared()->collect($file);

        return array_map(fn (array $type) => $type['name'], $types);
    }

    /**
     * @return list<string>
     */
    private function usedIn(ParsedFile $file): array
    {
        $uses = new NamesUsedAnywhere($this->roots)->collect($file);

        return array_values(array_unique(array_map(fn (NameUse $use) => $use->name, $uses)));
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a class used by core stays and a class used only by one domain is reported', ['tests/Fixtures/CoreCodeOfOneDomain'], [['class' => 'App\OnlyImported', 'domain' => 'Importer']], judge: new CoreCodeOfOneDomainValidator(base_path('tests/Fixtures/CoreCodeOfOneDomain'))), new FixtureCase('the tool moves exactly the class the fixture reports', ['tests/Fixtures/CoreCodeOfOneDomain'], [['class' => 'App\OnlyImported', 'domain' => 'Importer']], judge: new CoreCodeOfOneDomainValidator(base_path('tests/Fixtures/CoreCodeOfOneDomain')))];
            }
        };
    }
}
