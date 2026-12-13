<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Validators\Facts\NamesUsedAnywhere;
use Tests\Architecture\Validators\Facts\TypesDeclared;
use Tests\Support\ScanCache\DomainFileReader;

final readonly class CoreClassUsage
{
    public function __construct(private string $root, private ProjectRootList $namespaces) {}

    /** @return array<string, string> */
    public function usedByOneDomain(): array
    {
        $core = DomainFileReader::in([$this->root.'/app']);

        $roots = [
            $this->root.'/routes',
            $this->root.'/bootstrap',
            $this->root.'/config',
            $this->root.'/database',
        ];

        $coreFiles = [
            ...$core,
            ...DomainFileReader::in(array_values(array_filter($roots, is_dir(...)))),
        ];

        $domainFiles = DomainFileReader::in([
            ...DomainFileReader::foldersMatching($this->root.'/domain/*/src'),
            ...DomainFileReader::foldersMatching($this->root.'/domain/*/routes'),
            ...DomainFileReader::foldersMatching($this->root.'/domain/*/database'),
        ]);

        $byClass = [];

        foreach (CodeValidatorRegistry::findingsByFile(TypesDeclared::class, $core) as $path => $declarations) {
            foreach ($declarations as $declaration) {
                $byClass[$declaration['name']] = $path;
            }
        }

        foreach (NamesUsedAnywhere::usesIn($coreFiles, $this->namespaces) as $use) {
            if (isset($byClass[$use->name]) && $byClass[$use->name] !== $use->file) {
                unset($byClass[$use->name]);
            }
        }

        $owners = [];

        foreach (NamesUsedAnywhere::usesIn($domainFiles, $this->namespaces) as $use) {
            if (isset($byClass[$use->name])) {
                $relative = substr($use->file, strlen($this->root) + 1);

                $owners[$use->name][DomainFileReader::domainFolderOf($relative)] = true;
            }
        }

        $single = array_filter($owners, fn (array $domains) => count($domains) === 1);

        ksort($single);

        return array_map(array_key_first(...), $single);
    }
}
