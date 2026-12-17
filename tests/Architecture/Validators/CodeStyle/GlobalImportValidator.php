<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UseItem;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\GlobalImportRemover;

/**
 * A file without a namespace, such as a migration, imports no class of the global namespace (use stdClass;): PHP warns
 * about it, and a warning stops a migration while the journal updates. Each fault is "line<TAB>class".
 *
 * @extends CodeValidator<string>
 */
final readonly class GlobalImportValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'global-import:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            ...parent::paths(),
            base_path('database'),
            base_path('config'),
            base_path('routes'),
            ...self::domainFolders('database'),
            ...self::domainFolders('routes'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $imports = self::globalImportsIn($file->statements);

        return array_map(self::faultOf(...), $imports);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Write a class of the global namespace as \stdClass in a file without a namespace, never import it: PHP '
            .'warns, and the warning stops a migration during an update. Fix them with php tools/refactor global-imports --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new GlobalImportRemover();
    }

    /**
     * Each import of a class of the global namespace in statements outside any namespace; none in a namespaced file.
     *
     * @param  list<Node>  $statements
     * @return list<UseItem>
     */
    public static function globalImportsIn(array $statements): array
    {
        $namespaces = array_filter($statements, static fn (Node $statement): bool => $statement instanceof Namespace_);

        if ($namespaces !== []) {
            return [];
        }

        $imports = [];

        foreach ($statements as $statement) {
            if ($statement instanceof Use_ && $statement->type === Use_::TYPE_NORMAL) {
                $imports = [
                    ...$imports,
                    ...array_values(array_filter($statement->uses, self::isGlobal(...))),
                ];
            }
        }

        return $imports;
    }

    /**
     * Whether the import names a class of the global namespace.
     */
    private static function isGlobal(UseItem $item): bool
    {
        return count($item->name->getParts()) === 1;
    }

    /**
     * The fault of one import.
     */
    private static function faultOf(UseItem $item): string
    {
        return "{$item->getStartLine()}\t{$item->name}";
    }

    // ----------[ Tests ]----------

    /**
     * A global class imported in a file without a namespace is found; one in a namespaced file and a namespaced class are not.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a global class imported without a namespace is found',
                        [
                            'tests/Fixtures/GlobalImports/migration.php',
                            'tests/Fixtures/GlobalImports/Namespaced.php',
                        ],
                        [
                            "5\tstdClass",
                        ],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}
