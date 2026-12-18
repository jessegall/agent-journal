<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use Illuminate\Support\Str;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Modifiers;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Gives each listed model whose domain has its Delete<Model>Command a Delete in its list item's menu: an ActionableRecord
 * whose <Model>ActionsData deletes it through the reader action route once confirmed. A model that offers actions
 * already stays. Takes no arguments.
 */
final class DeleteActionWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * The contract.
     */
    private const string CONTRACT = 'App\Http\Pages\Contracts\ActionableRecord';

    /**
     * The actions.
     */
    private const string ACTIONS = 'App\Http\Data\RecordActionsData';

    /**
     * The listed.
     */
    private const string LISTED = 'ListedRecord';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->addDeleteActions(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function addDeleteActions(CodebaseTree $tree): void
    {
        foreach ($tree->files([self::LISTED]) as $file) {
            foreach ($file->nodesOf(Class_::class) as $model) {
                if ($model->namespacedName === null) {
                    continue;
                }

                $name = $model->namespacedName->toString();
                $command = self::deleteCommandOf($tree, $model, $file, $name);

                if ($command !== null && ! self::implementsActions($model)) {
                    $this->addDelete($tree, $file, $model, $command, $name);
                }
            }
        }
    }

    /**
     * The model's Delete<Model>Command, when its domain declares one; none for a model that is not listed.
     */
    private static function deleteCommandOf(CodebaseTree $tree, Class_ $model, TreeFile $file, string $name): string|null
    {
        $short = ClassNameText::shortName($name);
        $isListed = array_filter($model->implements, static fn (Name $contract): bool => $contract->getLast() === self::LISTED) !== [];
        $modelsNamespace = ClassNameText::namespaceOf($name);

        if (! $isListed || basename(dirname($file->path)) !== 'Models' || ! str_ends_with($modelsNamespace, '\\Models')) {
            return null;
        }

        $domain = substr($modelsNamespace, 0, -strlen('\\Models'));
        $command = "{$domain}\\Commands\\Delete{$short}\\Delete{$short}Command";

        if ($tree->classDeclaration($command) === null) {
            return null;
        }

        return $command;
    }

    /**
     * Whether the model already offers actions of its own.
     */
    private static function implementsActions(Class_ $model): bool
    {
        foreach ($model->implements as $contract) {
            if ($contract->getLast() === ClassNameText::shortName(self::CONTRACT)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Has the model offer its actions and writes the Data class that builds its Delete.
     */
    private function addDelete(CodebaseTree $tree, TreeFile $file, Class_ $model, string $command, string $name): void
    {
        $short = ClassNameText::shortName($name);
        $domain = substr(ClassNameText::namespaceOf($name), 0, -strlen('\\Models'));
        $data = "{$domain}\\Data\\{$short}ActionsData";
        $path = dirname($file->path, 2)."/Data/{$short}ActionsData.php";

        $tree->textFile($path)->rewriteText(self::dataCode($domain, $short, $name, $command));

        $file->import(self::CONTRACT);
        $file->import(self::ACTIONS);
        $file->import($data);

        $model->implements = [
            new Name(ClassNameText::shortName(self::CONTRACT)),
            ...$model->implements,
        ];

        $model->stmts = [
            ...$model->stmts,
            self::recordActionsMethod($short),
        ];

        $file->markChanged();
    }

    /**
     * The model's recordActions(), which hands the model to its actions Data class.
     */
    private static function recordActionsMethod(string $short): ClassMethod
    {
        $call = new StaticCall(new Name("{$short}ActionsData"), 'from', [new Arg(new Variable('this'))]);

        $method = new ClassMethod(new Identifier('recordActions'), [
            'flags' => Modifiers::PUBLIC,
            'returnType' => new Name(ClassNameText::shortName(self::ACTIONS)),
            'stmts' => [
                new Return_($call),
            ],
        ]);

        $words = Str::lower(Str::headline($short));

        $method->setDocComment(new Doc("/**\n     * The {$words}'s actions: deleting it.\n     */"));

        return $method;
    }

    /**
     * The code of the Data class that builds the model's Delete.
     */
    private static function dataCode(string $domain, string $short, string $model, string $command): string
    {
        $words = Str::lower(Str::headline($short));
        $deleted = ucfirst($words);
        $variable = lcfirst($short);
        $commandShort = ClassNameText::shortName($command);

        return "<?php\n\ndeclare(strict_types=1);\n\nnamespace {$domain}\\Data;\n\n"
            ."use App\\Http\\Data\\RecordActionsData;\nuse {$command};\nuse {$model};\n\n"
            ."/**\n * A {$words}'s actions in its list item's menu and on its reader, built from the model.\n */\n"
            ."final class {$short}ActionsData extends RecordActionsData\n{\n"
            ."    private const string DELETE_QUESTION = 'Delete this {$words}?';\n\n"
            ."    private const string DELETED = '{$deleted} deleted.';\n\n"
            ."    /**\n     * Deleting the {$words}, once it is confirmed.\n     */\n"
            ."    public static function from{$short}({$short} \${$variable}): self\n    {\n"
            ."        return self::of([])->withDelete({$commandShort}::class, \${$variable}->id, self::DELETE_QUESTION, self::DELETED);\n    }\n}\n";
    }

    // ----------[ Tests ]----------

    /**
     * A listed model whose domain deletes it gets its Delete action.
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
                return [
                    new ToolFixtureCase(
                        'a listed model whose domain deletes it gets its Delete action',
                        new DeleteActionWriter(),
                        [
                            'tests/Fixtures/RefactorTools/DeleteActions/Models/Shelf.php',
                            'tests/Fixtures/RefactorTools/DeleteActions/Commands/DeleteShelf/DeleteShelfCommand.php',
                            'tests/Fixtures/RefactorTools/DeleteActions/Data/ShelfActionsData.php',
                        ],
                    ),
                ];
            }
        };
    }
}
