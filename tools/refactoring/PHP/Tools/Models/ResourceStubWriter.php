<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use App\Engine\Data\JournalResource;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Modifiers;
use PhpParser\Node\DeclareItem;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Declare_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UseItem;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Writes an empty Resource for each model whose asResource() names one that is not there, for resource-shapes to fill.
 * Run as php tools/refactor resource-stubs [--apply].
 */
final class ResourceStubWriter extends RefactorTool
{
    private const array MODEL_BASES = ['RootModel', 'ChildModel'];

    private const string MODELS = '\\Models';

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->writeStubs(...)];
    }

    /**
     * Writes the Resource beside each model that names one of its own folder that no file declares.
     */
    private function writeStubs(CodebaseTree $tree): void
    {
        foreach ($tree->nodesOf(Class_::class, self::MODEL_BASES) as [$file, $model]) {
            $namespace = ClassNameText::namespaceOf((string) $model->namespacedName);
            $type = $model->getMethod('asResource')?->returnType;
            $isModel = in_array($model->extends?->getLast(), self::MODEL_BASES, true);

            if (! $isModel || ! $type instanceof Name || ! str_ends_with($namespace, self::MODELS)) {
                continue;
            }

            $resource = CodebaseTree::resolvedNameOf($type);
            $beside = substr($namespace, 0, -strlen(self::MODELS)).'\\Resources';

            if (ClassNameText::namespaceOf($resource) === $beside && ! $tree->declaringFileOf($resource) instanceof TreeFile) {
                self::addStub($tree, $file, $resource, ClassNameText::shortName((string) $model->namespacedName));
            }
        }
    }

    /**
     * Adds the file of the Resource, in the Resources folder beside the model's folder.
     */
    private static function addStub(CodebaseTree $tree, TreeFile $model, string $resource, string $modelName): void
    {
        $short = ClassNameText::shortName($resource);
        $base = ClassNameText::shortName(JournalResource::class);
        $folder = dirname($model->path, 2).'/Resources';

        // A file that is there is never written over, also when the package's autoload map does not lead to it.
        if (is_file("{$folder}/{$short}.php")) {
            return;
        }

        $class = new Class_($short, [
            'flags' => Modifiers::FINAL,
            'extends' => new Name($base, ['resolvedName' => new FullyQualified(JournalResource::class)]),
        ]);

        $class->setDocComment(new Doc("/**\n * A ".lcfirst($modelName)." as it is sent out.\n */"));

        $tree->addFile("{$folder}/{$short}.php", [
            new Declare_([new DeclareItem('strict_types', new Int_(1))]),
            new Namespace_(new Name(ClassNameText::namespaceOf($resource)), [
                new Use_([new UseItem(new Name(JournalResource::class))]),
                $class,
            ]),
        ]);
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                $folder = 'tests/Fixtures/RefactorTools/ResourceStubs';

                return [
                    new ToolFixtureCase(
                        'a model whose Resource is not there gets an empty one, and one that has it is left alone',
                        new ResourceStubWriter(),
                        [
                            "{$folder}/Models/Crate.php",
                            "{$folder}/Models/Lid.php",
                            "{$folder}/Resources/LidResource.php",
                        ],
                        ["{$folder}/Resources/CrateResource.php"],
                    ),
                ];
            }
        };
    }
}
