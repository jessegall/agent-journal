<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Types;

use App\Deprecated\Support\Types\Exceptions\TypeOwnerRepeated;
use Spatie\TypeScriptTransformer\Collections\TransformedCollection;
use Spatie\TypeScriptTransformer\Data\ModuleImportResolvedReference;
use Spatie\TypeScriptTransformer\Data\WriteableFile;
use Spatie\TypeScriptTransformer\References\ClassStringReference;
use Spatie\TypeScriptTransformer\References\Reference;
use Spatie\TypeScriptTransformer\Transformed\Transformed;
use Spatie\TypeScriptTransformer\Writers\FlatModuleWriter;
use Spatie\TypeScriptTransformer\Writers\Writer;
use App\Deprecated\Support\Types\TypeOwnerMap;
use App\Deprecated\Support\Types\OwnedTypeReference;

/**
 * Writes each owner's types to generated/types/<owner>/index.ts, importing across owners where a type names another
 * owner's, and keeps generated/types/all.ts as a file that re-exports them all for the pages that still import it.
 *
 * @deprecated
 */
final readonly class DomainTypeWriter implements Writer
{
    public const string COMPATIBILITY_FILE = 'generated/types/all.ts';

    /**
     * One row per transformed PHP type: its class, owner key, exported symbol and module, sorted by class.
     */
    public const string TYPE_OWNERS_FILE = 'generated/type-owners.json';

    public function __construct(private TypeOwnerMap $owners) {}

    public function output(array $transformed, TransformedCollection $transformedCollection): array
    {
        $byPath = [];

        foreach ($transformed as $type) {
            $byPath[$this->pathOf($type)][] = $type;
        }

        $files = $this->moduleFiles($byPath, $transformedCollection);

        $exports = $this->ownerExportLines($byPath);

        return [
            ...$files,
            new WriteableFile(self::TYPE_OWNERS_FILE, $this->typeOwners($transformed)),
            new WriteableFile(self::COMPATIBILITY_FILE, self::compatibilityTextOf($exports)),
        ];
    }

    /**
     * @param  list<Transformed>  $types
     */
    private function assertUniqueSymbols(array $types): void
    {
        $names = [];

        foreach ($types as $type) {
            $name = (string) $type->getName();
            $reference = $type->getReference();

            if ($this->hasExistingClassName($names, $name, $reference)) {
                throw TypeOwnerRepeated::forSymbol($name, $this->owners->ownerOf($reference->classString));
            }

            $names[$name] = true;
        }
    }

    /**
     * One export line per owner naming its types, leaving out a name more than one owner exports: such a name means
     * nothing unambiguous here, so a page that uses it imports it from its owner.
     *
     * @param  array<string, list<Transformed>>  $typesByPath
     * @return list<string>
     */
    private function ownerExportLines(array $typesByPath): array
    {
        $names = array_map(
            $this->typeNamesOf(...),
            $typesByPath,
        );

        $owners = array_count_values(array_merge(...array_values($names)));
        $exports = [];

        foreach ($names as $path => $declaredNames) {
            $unique = array_values(array_filter($declaredNames, fn (string $name) => $owners[$name] === 1));
            sort($unique);
            $ownerPath = basename(dirname($path));
            $exports[] = 'export type { '.implode(', ', $unique)." } from './{$ownerPath}';";
        }

        return $exports;
    }

    public function resolveReference(Transformed $transformed): ModuleImportResolvedReference
    {
        return new ModuleImportResolvedReference((string) $transformed->getName(), $this->pathOf($transformed));
    }

    /**
     * @param  array<Transformed>  $transformed
     */
    private function typeOwners(array $transformed): string
    {
        $records = [];

        foreach ($transformed as $type) {
            $reference = $type->getReference();

            if (! $this->isClassReference($reference)) {
                continue;
            }

            $records[$reference->classString] = [
                'class' => $reference->classString,
                'owner' => $this->owners->ownerOf($reference->classString),
                'symbol' => $type->getName(),
                'module' => $this->pathOf($type),
            ];
        }

        ksort($records);

        return json_encode(array_values($records), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
    }

    private function pathOf(Transformed $transformed): string
    {
        $reference = $transformed->getReference();

        $owner = $this->owner($reference);

        return "generated/types/{$owner}/index.ts";
    }

    /**
     * @param  list<string>  $exports
     */
    private static function compatibilityTextOf(array $exports): string
    {
        $lines = implode("\n", $exports);

        return "// Generated; re-exports every owner's types for the pages that still import this file.\n{$lines}\n";
    }

    private function owner(Reference $reference): string
    {
        if ($this->isOwnedTypeReference($reference)) {
            return $this->owners->ownerOf($reference->source);
        }

        if (! $this->isClassStringReference($reference)) {
            return 'shared';
        }

        return $this->owners->ownerOf(
            $reference->classString,
        );
    }

    /**
     * @param  list<Transformed>  $types
     * @return list<string>
     */
    private function typeNamesOf(array $types): array
    {
        return array_map(fn (Transformed $type) => (string) $type->getName(), $types);
    }

    /**
     * @param  array<string, list<Transformed>>  $byPath
     * @return list<WriteableFile>
     */
    private function moduleFiles(array $byPath, TransformedCollection $transformedCollection): array
    {
        ksort($byPath);
        $files = [];

        foreach ($byPath as $path => $types) {
            $this->assertUniqueSymbols($types);
            array_push($files, ...new FlatModuleWriter($path)->output($types, $transformedCollection));
        }

        return $files;
    }

    /** @phpstan-assert-if-true OwnedTypeReference $reference */
    private function isOwnedTypeReference(Reference $reference): bool
    {
        return $reference instanceof OwnedTypeReference;
    }

    /** @phpstan-assert-if-true ClassStringReference $reference */
    private function isClassStringReference(Reference $reference): bool
    {
        return $reference instanceof ClassStringReference;
    }

    /**
     * @param  array<array-key, mixed>  $names
     *
     * @phpstan-assert-if-true =\Spatie\TypeScriptTransformer\References\ClassStringReference $reference
     */
    private function hasExistingClassName(
        array $names,
        string $name,
        Reference $reference,
    ): bool {
        return isset($names[$name]) && $reference instanceof ClassStringReference;
    }

    /** @phpstan-assert-if-true ClassStringReference $reference */
    private function isClassReference(Reference $reference): bool
    {
        return $reference instanceof ClassStringReference;
    }
}
