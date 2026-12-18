<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use App\Engine\Bus\Command;
use App\Engine\Options\Option;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\UnionType;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\NullableTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\PhpDocParser\Ast\Type\UnionTypeNode;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\HandledCommandReader;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\DocumentationComment;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\ResourceTypeMap;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TreeValueTypeReader;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Fixes what CommandReturnValidator finds: writes @extends Command<T> on every command, where T is what the bus hands
 * back for its handler's handle(): its @return type, else its return type, each model as its resource and void as
 * null. A command whose template already says that keeps its comment. Takes no arguments.
 */
final class CommandReturnWriter extends RefactorTool
{
    /**
     * The command base every template extends.
     */
    private const string COMMAND = 'Command';

    /**
     * The template an abstract command base hands on: what dispatching its commands gives back.
     */
    private const string RETURNED = 'TReturn';

    /**
     * The @template line of an abstract command base: what it hands on, mixed where a type names the base alone.
     */
    private const string TEMPLATE = 'TReturn = mixed';

    /**
     * The type of a handler that yields jobs or events and returns its result after them.
     */
    private const string GENERATOR = 'Generator';

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeBaseTemplates(...),
            $this->writeTemplates(...),
        ];
    }

    /**
     * Writes the template of the command of each handler.
     */
    private function writeTemplates(CodebaseTree $tree): void
    {
        $resources = ResourceTypeMap::of($tree);
        $values = new TreeValueTypeReader($tree, new TypeFamilyIndex($tree));

        foreach ($tree->files(['Handles']) as $handlerFile) {
            foreach ($handlerFile->nodesOf(Class_::class) as $handler) {
                $command = HandledCommandReader::commandNameOf($handler);
                $handle = $handler->getMethod('handle');

                if ($command === null || $handle === null) {
                    continue;
                }

                $returned = self::returnedTypeOf($handle, $handlerFile, $values);
                $receipt = self::receiptOf($returned, $resources);

                self::writeTemplate($tree, CodebaseTree::resolvedNameOf($command), $receipt);
            }
        }
    }

    /**
     * The type handle() returns, its classes in full: its @return type when it has one, else its return type.
     */
    private static function returnedTypeOf(ClassMethod $handle, TreeFile $file, TreeValueTypeReader $values): TypeNode
    {
        $documented = $handle->getDocComment()?->getText();
        $returned = $documented === null ? null : DocumentationComment::returnTypeOf($documented);
        $isGenerator = $handle->returnType instanceof Name && $handle->returnType->toString() === self::GENERATOR;

        if ($returned !== null) {
            return self::resolvedIn($returned, $file);
        }

        if ($isGenerator) {
            return self::generatorResultOf($handle, $values);
        }

        return self::nativeTypeOf($handle->returnType);
    }

    /**
     * The type of the value a Generator handler returns after it yields, as the tree gives it; null for one that
     * returns nothing or a value the tree cannot type.
     */
    private static function generatorResultOf(ClassMethod $handle, TreeValueTypeReader $values): TypeNode
    {
        foreach (TreeFile::findInstancesIn($handle->stmts ?? [], Return_::class, self::returnsValue(...)) as $return) {
            $type = $return->expr === null ? null : $values->typeOf($return->expr);

            if ($type !== null) {
                return new IdentifierTypeNode($type);
            }
        }

        return new IdentifierTypeNode('null');
    }

    /**
     * Whether the return gives a value.
     */
    private static function returnsValue(Return_ $return): bool
    {
        return $return->expr !== null;
    }

    /**
     * The doc type of a native return type, its classes in full, void as null.
     */
    private static function nativeTypeOf(Node|null $type): TypeNode
    {
        return match (true) {
            $type instanceof Name => new IdentifierTypeNode(CodebaseTree::resolvedNameOf($type)),
            $type instanceof NullableType => new NullableTypeNode(self::nativeTypeOf($type->type)),
            $type instanceof UnionType => new UnionTypeNode(array_map(self::nativeTypeOf(...), $type->types)),
            $type instanceof Identifier && $type->toString() !== 'void' => new IdentifierTypeNode($type->toString()),
            default => new IdentifierTypeNode('null'),
        };
    }

    /**
     * The doc type with each class named in full, as the file names it.
     */
    private static function resolvedIn(TypeNode $type, TreeFile $file): TypeNode
    {
        return ResourceTypeMap::mappedNames($type, $file->fullNameOf(...));
    }

    /**
     * The type the bus hands back for the type: each model as its resource.
     */
    private static function receiptOf(TypeNode $type, ResourceTypeMap $resources): TypeNode
    {
        return $resources->withResources(self::resultOf($type));
    }

    /**
     * What the handler's result is: a Generator's returned value, null for one that names none, else the type itself.
     */
    private static function resultOf(TypeNode $type): TypeNode
    {
        return match (true) {
            $type instanceof GenericTypeNode && (string) $type->type === self::GENERATOR => $type->genericTypes[3]
                ?? new IdentifierTypeNode('null'),
            $type instanceof IdentifierTypeNode && $type->name === self::GENERATOR => new IdentifierTypeNode('null'),
            default => $type,
        };
    }

    /**
     * Sets the command's template to the type, importing the classes it names, unless it says that already.
     */
    private static function writeTemplate(CodebaseTree $tree, string $command, TypeNode $receipt): void
    {
        $file = $tree->declaringFileOf($command);
        $class = $tree->classDeclaration($command);

        if ($file === null || ! $class instanceof Class_ || $class->extends === null) {
            return;
        }

        $short = ResourceTypeMap::mappedNames($receipt, ClassNameText::shortName(...));
        $template = new GenericTypeNode(new IdentifierTypeNode($class->extends->getLast()), [$short]);
        $comment = Option::fromValue($class->getDocComment()?->getText());
        $current = $comment->map(DocumentationComment::extendedTypeOf(...))->getOrElse(null);

        if ((string) $current === (string) $template) {
            return;
        }

        foreach (ResourceTypeMap::classNamesIn($receipt) as $name) {
            if (! $file->sharesNamespaceWith($name)) {
                $file->import($name);
            }
        }

        $class->setDocComment(new Doc(DocumentationComment::withTag('@extends', (string) $template, $comment)));

        $file->markChanged();
    }

    /**
     * Gives each abstract command base the template it hands on to its parent: a template line of TReturn, mixed by
     * default, and an extends line of its parent given TReturn.
     */
    private function writeBaseTemplates(CodebaseTree $tree): void
    {
        $types = new TypeFamilyIndex($tree);

        foreach ($tree->nodesOf(Class_::class, [self::COMMAND]) as [$file, $class]) {
            $name = $class->namespacedName?->toString();
            $isBase = $name !== null && $class->isAbstract() && $types->isBelow($name, Command::class);

            if (! $isBase || $class->extends === null) {
                continue;
            }

            $comment = $class->getDocComment()?->getText();
            $extended = "{$class->extends->getLast()}<".self::RETURNED.'>';

            if ($comment === null || self::isTemplated($comment, $extended)) {
                continue;
            }

            $tags = [
                '@template' => self::TEMPLATE,
                '@extends' => $extended,
            ];

            $written = DocumentationComment::of(DocumentationComment::textOf($comment), $tags);

            $class->setDocComment(new Doc($written));

            $file->markChanged();
        }
    }

    /**
     * Whether the base's comment hands on the template already: its @template and @extends lines say so.
     */
    private static function isTemplated(string $comment, string $extended): bool
    {
        return DocumentationComment::tagValueOf($comment, '@template') === self::TEMPLATE
            && DocumentationComment::tagValueOf($comment, '@extends') === $extended;
    }

    // ----------[ Tests ]----------

    /**
     * A command without a template gets its handler's, a model as its resource; one that names the model gets the
     * resource in an Option; one that says void or a number stays as it is.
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
                        'Each command says what its handler gives back, a model as its resource.',
                        new CommandReturnWriter(),
                        [
                            'tests/Fixtures/RefactorTools/CommandReturns/CreateShelfCommand.php',
                            'tests/Fixtures/RefactorTools/CommandReturns/CreateShelfHandler.php',
                            'tests/Fixtures/RefactorTools/CommandReturns/FindShelfCommand.php',
                            'tests/Fixtures/RefactorTools/CommandReturns/FindShelfHandler.php',
                            'tests/Fixtures/RefactorTools/CommandReturns/MoveShelfCommand.php',
                            'tests/Fixtures/RefactorTools/CommandReturns/MoveShelfHandler.php',
                            'tests/Fixtures/RefactorTools/CommandReturns/ShelfCommand.php',
                            'tests/Fixtures/RefactorTools/CommandReturns/RemoveShelfCommand.php',
                            'tests/Fixtures/RefactorTools/CommandReturns/RemoveShelfHandler.php',
                            'tests/Fixtures/RefactorTools/CommandReturns/Shelf.php',
                            'tests/Fixtures/RefactorTools/CommandReturns/ShelfResource.php',
                        ],
                    ),
                ];
            }
        };
    }
}
