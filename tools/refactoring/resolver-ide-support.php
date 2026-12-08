<?php

declare(strict_types=1);

use App\Support\Resolver\ModelResolver;
use Illuminate\Support\Str;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\RefactoringTool;
use Tools\Refactoring\SourceEdit;

/**
 * Moves each model resolver's typed reads by id (modelClass, one, option, collection, paginator) into its trait
 * Concerns/<X>ResolverIdeSupport beside it, which the resolver uses, so the resolver holds only its scopes and
 * narrowings.
 *
 *   php tools/refactoring/resolver-ide-support.php [--apply] app domain
 */

require __DIR__.'/../../vendor/autoload.php';

final class ResolverIdeSupportWriter extends RefactoringTool
{
    private const array TYPED_READS = [
        'modelClass',
        'one',
        'option',
        'collection',
        'paginator',
    ];

    /**
     * @return list<SourceEdit>
     */
    protected function editsOf(ParsedFile $file): array
    {
        $resolver = self::resolverIn($file);
        $reads = $resolver === null ? [] : self::typedReadsOf($resolver);

        if ($resolver === null || $reads === []) {
            return [];
        }

        $class = $resolver->namespacedName?->toString() ?? '';
        $trait = self::traitNameOf($class);
        $this->addNewFile(self::traitPathOf($file->path, $class), self::traitCode($file, $class, $trait, $reads));

        $opening = strpos($file->code, '{', $resolver->getStartFilePos());
        $short = class_basename($trait);
        $removals = array_map(static fn (Stmt\ClassMethod $read) => SourceEdit::removingMember($file->code, $read), $reads);

        return [
            SourceEdit::inserting($opening + 1, "\n    use {$short};\n"),
            ...$removals,
            ...$this->importEdits($file, $trait),
        ];
    }

    private static function resolverIn(ParsedFile $file): Stmt\Class_|null
    {
        foreach (new NodeFinder()->findInstanceOf($file->statements, Stmt\Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';
            $isResolver = ! $class->isAbstract() && class_exists($name) && is_subclass_of($name, ModelResolver::class);

            if ($isResolver) {
                return $class;
            }
        }

        return null;
    }

    /**
     * The resolver's own typed reads by id, in the order it declares them.
     *
     * @return list<Stmt\ClassMethod>
     */
    private static function typedReadsOf(Stmt\Class_ $resolver): array
    {
        return array_values(array_filter($resolver->getMethods(), self::isTypedRead(...)));
    }

    private static function isTypedRead(Stmt\ClassMethod $method): bool
    {
        return $method->isStatic() && in_array($method->name->toString(), self::TYPED_READS, true);
    }

    private static function traitNameOf(string $resolver): string
    {
        $namespace = Str::beforeLast($resolver, '\\');
        $short = class_basename($resolver);

        return "{$namespace}\\Concerns\\{$short}IdeSupport";
    }

    private static function traitPathOf(string $resolverPath, string $resolver): string
    {
        $short = class_basename($resolver);

        return dirname($resolverPath)."/Concerns/{$short}IdeSupport.php";
    }

    /**
     * The trait's file: the resolver's imports and the resolver itself, then its typed reads as the resolver wrote
     * them. Pint drops the imports the trait does not use.
     *
     * @param  list<Stmt\ClassMethod>  $reads
     */
    private static function traitCode(ParsedFile $file, string $resolver, string $trait, array $reads): string
    {
        $imports = self::importsOf($file);
        $imports[] = "use {$resolver};";
        sort($imports);
        $importLines = implode("\n", array_unique($imports));
        $methods = implode("\n\n", array_map(static fn (Stmt\ClassMethod $read) => self::sourceOf($file, $read), $reads));
        $namespace = Str::beforeLast($trait, '\\');
        $short = class_basename($trait);
        $resolverShort = class_basename($resolver);

        return <<<PHP
            <?php

            declare(strict_types=1);

            namespace {$namespace};

            {$importLines}

            /**
             * The reads by id of {$resolverShort}, typed for the editor and PHPStan: each names what resolve() gives after it.
             */
            trait {$short}
            {
            {$methods}
            }

            PHP;
    }

    /**
     * @return list<string>
     */
    private static function importsOf(ParsedFile $file): array
    {
        $imports = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, Stmt\Use_::class) as $import) {
            $imports[] = substr($file->code, $import->getStartFilePos(), $import->getEndFilePos() - $import->getStartFilePos() + 1);
        }

        return $imports;
    }

    /**
     * The method's text with its doc comment, as indented in the resolver.
     */
    private static function sourceOf(ParsedFile $file, Stmt\ClassMethod $method): string
    {
        $removal = SourceEdit::removingLinesOf($file->code, $method);

        return rtrim(substr($file->code, $removal->start, $removal->end - $removal->start), "\n");
    }
}

exit(new ResolverIdeSupportWriter()->run($_SERVER['argv'] ?? []));
