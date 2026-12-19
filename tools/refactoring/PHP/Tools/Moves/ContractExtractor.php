<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Moves;

use Illuminate\Support\Str;
use InvalidArgumentException;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\DeclareItem;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Declare_;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\CloningVisitor;
use PhpParser\NodeVisitorAbstract;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\ContractTypesStep;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\DocumentationComment;
use Tools\Refactoring\PHP\Support\MethodCallIndex;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TreeMethod;
use Tools\Refactoring\PHP\Support\TreeNodeIndex;

/**
 * Writes a contract with the methods of a class that code outside its namespace calls, has the class fill it in, and
 * names the contract wherever that code names the class as a type; the tests keep the class. Takes pairs of a class and
 * its contract: extract-contracts <Class> <Contract> [<Class> <Contract>...].
 */
final class ContractExtractor extends RefactorTool implements ArgumentReceiver
{
    /**
     * What a method of the class says once its contract describes it.
     */
    private const string INHERITED = "/**\n     * {@inheritDoc}\n     */";

    /**
     * @param  array<string, string>  $contracts  the contract of each class, both by their full name
     */
    public function __construct(private readonly array $contracts) {}

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $words = Str::of(implode(' ', $arguments))->squish()->explode(' ');
        $names = $words->map(static fn (string $name): string => ltrim($name, '\\'))->all();

        if (count($names) % 2 !== 0) {
            throw new InvalidArgumentException('Name each class with its contract.');
        }

        return new self(array_column(array_chunk($names, 2), 1, 0));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        $types = [];

        foreach ($this->contracts as $class => $contract) {
            $types[] = new ContractTypesStep($class, $contract, hasTests: false);
        }

        return [$this->writeContracts(...), ...$types, UnusedImportDropper::class];
    }

    /**
     * Writes the contract of each class and has the class fill it in.
     */
    private function writeContracts(CodebaseTree $tree): void
    {
        $methods = [];

        foreach (array_keys($this->contracts) as $className) {
            array_push($methods, ...self::offeredMethodsOf($tree, $className));
        }

        $calls = MethodCallIndex::of($tree, $methods, TreeNodeIndex::of($tree, MethodCallIndex::CALL_SITES));

        foreach ($this->contracts as $className => $contract) {
            $used = array_filter(
                $methods,
                static fn (TreeMethod $method): bool => $method->className === $className && self::isUsedOutside($method, $calls),
            );

            if ($used !== []) {
                self::writeContract($tree, $contract, array_values($used));
            }
        }
    }

    /**
     * The methods an object of the class offers: the public ones, without its constructor and its static ones.
     *
     * @param  CodebaseTree  $tree
     * @param  string  $className
     * @return list<TreeMethod>
     */
    private static function offeredMethodsOf(CodebaseTree $tree, string $className): array
    {
        $file = $tree->declaringFileOf($className);
        $class = $tree->classDeclaration($className);

        if ($file === null || ! $class instanceof Class_) {
            throw new InvalidArgumentException("No class {$className} is in the code.");
        }

        $offered = array_filter(
            $class->getMethods(),
            static fn (ClassMethod $method): bool => $method->isPublic() && ! $method->isStatic() && ! $method->isMagic(),
        );

        return array_map(
            static fn (ClassMethod $method): TreeMethod => new TreeMethod($file, $class, $className, $method),
            array_values($offered),
        );
    }

    /**
     * Whether code outside the namespace of the class calls the method, its tests left out.
     */
    private static function isUsedOutside(TreeMethod $method, MethodCallIndex $calls): bool
    {
        foreach ($calls->callsOf($method->target()) as [$file]) {
            if (! $file->sharesNamespaceWith($method->className) && ! $file->isTest()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Writes the contract with the methods, each with its own words, and has their class fill it in.
     *
     * @param  CodebaseTree  $tree
     * @param  string  $contract
     * @param  list<TreeMethod>  $methods
     */
    private static function writeContract(CodebaseTree $tree, string $contract, array $methods): void
    {
        ['file' => $classFile, 'class' => $class, 'className' => $className] = get_object_vars($methods[0]);

        $imports = [];
        $declared = [];

        foreach ($methods as $method) {
            array_push($imports, ...self::classesNamedBy($tree, $classFile, $method->method));

            $declared[] = self::declarationOf($method->method);

            self::describeByContract($method->method);
        }

        $interface = new Interface_(ClassNameText::shortName($contract), ['stmts' => $declared]);
        $description = DocumentationComment::textOf((string) $class->getDocComment()?->getText());

        $interface->setDocComment(new Doc("/**\n * ".str_replace("\n", "\n * ", $description)."\n */"));

        $strict = new Declare_([new DeclareItem('strict_types', new Int_(1))]);
        $namespace = new Namespace_(new Name(ClassNameText::namespaceOf($contract)), [$interface]);
        $file = $tree->addFile(self::pathOf($classFile->path, $className, $contract), [$strict, $namespace]);

        foreach (array_unique($imports) as $import) {
            if (ClassNameText::namespaceOf($import) !== ClassNameText::namespaceOf($contract)) {
                $file->import($import);
            }
        }

        $class->implements[] = new Name('Contracts\\'.ClassNameText::shortName($contract));

        if (! $classFile->sharesNamespaceWith(ClassNameText::namespaceOf($contract))) {
            $classFile->import(ClassNameText::namespaceOf($contract));
        }

        $classFile->import(Override::class);

        $classFile->markChanged();
    }

    /**
     * The file of the contract, in the folder of its namespace beside that of the class.
     */
    private static function pathOf(string $classPath, string $className, string $contract): string
    {
        $owner = ClassNameText::namespaceOf(ClassNameText::namespaceOf($contract));
        $depth = max(1, substr_count(Str::after($className, $owner), '\\'));

        return dirname($classPath, $depth).'/Contracts/'.ClassNameText::shortName($contract).'.php';
    }

    /**
     * The method as the contract declares it: without a body, its attributes and the namespaces of its types.
     */
    private static function declarationOf(ClassMethod $method): ClassMethod
    {
        /** @var ClassMethod $declared */
        [$declared] = new NodeTraverser(new CloningVisitor())->traverse([$method]);

        $declared->stmts = null;
        $declared->attrGroups = [];
        $declared->flags = Modifiers::PUBLIC;

        $shortener = new class extends NodeVisitorAbstract
        {
            #[Override]
            public function leaveNode(Node $node): Node|null
            {
                if (! $node instanceof Name) {
                    return null;
                }

                return new Name($node->getLast());
            }
        };

        new NodeTraverser($shortener)->traverse([$declared]);

        return $declared;
    }

    /**
     * Every class the parameters, the return and the doc comment of the method name.
     *
     * @param  CodebaseTree  $tree
     * @param  TreeFile  $file
     * @param  ClassMethod  $method
     * @return list<string>
     */
    private static function classesNamedBy(CodebaseTree $tree, TreeFile $file, ClassMethod $method): array
    {
        $types = array_filter([...$method->getParams(), $method->getReturnType()]);
        $names = [];

        foreach ($types as $type) {
            $typeNames = TreeFile::findInstancesIn($type, Name::class, static fn (Name $name): bool => ! $name->isSpecialClassName());

            array_push($names, ...array_map(CodebaseTree::resolvedNameOf(...), $typeNames));
        }

        $imported = $file->imports();

        foreach (DocumentationComment::typeNamesOf((string) $method->getDocComment()?->getText()) as $name) {
            $beside = $file->namespaceName()->getOrElse('Global').'\\'.$name;

            if (isset($imported[strtolower($name)])) {
                $names[] = $imported[strtolower($name)];
            } elseif ($tree->classDeclaration($beside) !== null) {
                $names[] = $beside;
            }
        }

        return $names;
    }

    /**
     * Leaves the words of the method to its contract, and has PHP check that the contract declares it.
     */
    private static function describeByContract(ClassMethod $method): void
    {
        $method->setDocComment(new Doc(self::INHERITED));

        $isMarked = TreeFile::findInstancesIn($method->attrGroups, Attribute::class, self::isOverride(...)) !== [];

        if (! $isMarked) {
            array_unshift($method->attrGroups, new AttributeGroup([new Attribute(new Name('Override'))]));
        }
    }

    /**
     * Whether the attribute is Override.
     */
    private static function isOverride(Node $attribute): bool
    {
        return $attribute instanceof Attribute && CodebaseTree::resolvedNameOf($attribute->name) === Override::class;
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
                return [
                    new ToolFixtureCase(
                        'The contract holds the methods another namespace calls, the class fills it in, and the caller names the contract; a test keeps the class.',
                        new ContractExtractor([
                            'Tests\Fixtures\RefactorTools\ExtractContracts\Shelf' => 'Tests\Fixtures\RefactorTools\ExtractContracts\Contracts\Shelf',
                        ]),
                        [
                            'tests/Fixtures/RefactorTools/ExtractContracts/Shelf.php',
                            'tests/Fixtures/RefactorTools/ExtractContracts/Reader.php',
                        ],
                    ),
                ];
            }
        };
    }
}
