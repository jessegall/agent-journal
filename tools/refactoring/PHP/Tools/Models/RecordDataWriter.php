<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\DeclareItem;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Declare_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Models\RecordDataValidator;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\NodeCopier;
use Tools\Refactoring\PHP\Support\RecordDataContext;
use Tools\Refactoring\PHP\Support\RecordDataRewriter;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what RecordDataValidator finds: moves a model's reader or list item body into from<Model>() of its Data class
 * beside the Models folder, and leaves return <Model>ReaderData::from($this). Private members only the body uses move
 * with it; one that queries the model, or that the model also uses, turns public and stays on the model.
 */
final class RecordDataWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * Each builder with the ending of the Data class that takes its body.
     */
    private const array SUFFIXES = [
        'toRecordReader' => 'ReaderData',
        'toListItem' => 'ListItemData',
        'recordActions' => 'ActionsData',
    ];

    /**
     * The local a moved body's own variable of the model's name is renamed to.
     */
    private const string RENAMED_LOCAL = 'resource';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->moveBuilders(...), UnusedImportDropper::class];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function moveBuilders(CodebaseTree $tree): void
    {
        foreach ($tree->files(RecordDataValidator::BUILDERS) as $file) {
            foreach (array_filter($file->nodesOf(Class_::class), RecordDataValidator::isRecord(...)) as $class) {
                foreach (self::SUFFIXES as $name => $suffix) {
                    $builder = $class->getMethod($name);

                    if ($builder !== null && $builder->stmts !== null && ! RecordDataValidator::isOneLine($builder)) {
                        $this->moveBuilder($tree, $file, $class, $builder, $suffix);
                    }
                }
            }
        }
    }

    /**
     * @param  CodebaseTree  $tree
     * @param  TreeFile  $file
     * @param  Class_  $class
     * @param  ClassMethod  $builder
     * @param  string  $suffix
     * @return void
     */
    private function moveBuilder(CodebaseTree $tree, TreeFile $file, Class_ $class, ClassMethod $builder, string $suffix): void
    {
        if ($class->namespacedName === null || $class->name === null) {
            return;
        }

        $model = $class->namespacedName->toString();
        $short = $class->name->toString();
        $folder = dirname($file->path);

        if (basename($folder) !== 'Models' || ! str_ends_with(ClassNameText::namespaceOf($model), '\\Models')) {
            return;
        }

        $methods = [];
        $constants = [];

        self::collectMovedMembers($class, $builder, $methods, $constants);

        $moved = [$builder, ...array_values(array_filter(array_map($class->getMethod(...), $methods)))];

        $variable = lcfirst($short);

        if (self::hasClosureOverObject($moved) || self::isLocalTaken($moved, self::RENAMED_LOCAL, $variable)) {
            return;
        }

        $data = substr(ClassNameText::namespaceOf($model), 0, -strlen('Models'))."Data\\{$short}{$suffix}";
        $base = CodebaseTree::resolvedNameOf(self::returnTypeNameOf($builder));
        $instanceMethods = self::instanceMethodsOf($class, $methods);
        $context = new RecordDataContext($model, $variable, $data, $base, $methods, $constants, $instanceMethods);

        $members = [
            ...self::movedConstantsOf($class, $constants),
            self::fromMethodOf($builder, $context),
            ...array_map(self::movedMethodOf($class, ?, $context), $methods),
        ];

        $dataFile = $this->writeDataClass($tree, $folder, $context, $short.$suffix, $members);

        self::importDocumentTypes($tree, $file, $dataFile, $moved);
        self::publishMembersOnModel($class, $moved, $methods, $constants);
        self::removeMembers($class, $methods, $constants);

        $file->import($data);

        $builder->stmts = [
            new Return_(new StaticCall(new Name($short.$suffix), 'from', [new Arg(new Variable('this'))])),
        ];

        $file->markChanged();
    }

    /**
     * Collects the private methods and constants that only the builder, and what moves with it, uses.
     *
     * @param  Class_  $class
     * @param  ClassMethod  $builder
     * @param  list<string>  $methods
     * @param  list<string>  $constants
     */
    private static function collectMovedMembers(Class_ $class, ClassMethod $builder, array &$methods, array &$constants): void
    {
        do {
            $before = count($methods) + count($constants);

            $inside = [$builder, ...array_values(array_filter(array_map($class->getMethod(...), $methods)))];

            $outside = array_values(array_filter($class->stmts, static fn (Stmt $member): bool => ! in_array($member, $inside, true)));
            [$usedMethods, $usedConstants] = self::membersUsedBy($inside);
            [$elsewhereMethods, $elsewhereConstants] = self::membersUsedBy($outside);

            foreach ($usedMethods as $name) {
                $method = $class->getMethod($name);

                $isMoved = $method !== null
                    && ! $method->isPublic()
                    && ! in_array($name, $elsewhereMethods, true)
                    && ! self::queriesTheModel($method);

                if ($isMoved && ! in_array($name, $methods, true)) {
                    $methods[] = $name;
                }
            }

            foreach ($usedConstants as $name) {
                $constant = self::constantOf($class, $name);
                $isMoved = $constant !== null && ! $constant->isPublic() && ! in_array($name, $elsewhereConstants, true);

                if ($isMoved && ! in_array($name, $constants, true)) {
                    $constants[] = $name;
                }
            }
        } while (count($methods) + count($constants) !== $before);
    }

    /**
     * Whether the method calls on what one of the model's methods gives back, such as a query of a relation, which
     * stays on the model.
     */
    private static function queriesTheModel(ClassMethod $method): bool
    {
        $calls = TreeFile::findIn($method, static fn (Node $node): bool => $node instanceof MethodCall
            && $node->var instanceof MethodCall
            && $node->var->var instanceof Variable
            && $node->var->var->name === 'this');

        return $calls !== [];
    }

    /**
     * The names of the class's own methods and constants the nodes use through $this, self or static.
     *
     * @param  list<Node>  $nodes
     * @return array{list<string>, list<string>}
     */
    private static function membersUsedBy(array $nodes): array
    {
        $methods = [];
        $constants = [];

        foreach (TreeFile::findIn($nodes, static fn (Node $node): bool => true) as $node) {
            $name = self::classMemberNameOf($node);

            if ($name === null) {
                continue;
            }

            if ($node instanceof ClassConstFetch) {
                $constants[] = $name;
            } else {
                $methods[] = $name;
            }
        }

        return [array_values(array_unique($methods)), array_values(array_unique($constants))];
    }

    /**
     * The name of the class's own method or constant the node reaches through $this, self or static; none for any other.
     */
    private static function classMemberNameOf(Node $node): string|null
    {
        $isModelCall = $node instanceof MethodCall && $node->var instanceof Variable && $node->var->name === 'this';

        $isClassCall = ($node instanceof StaticCall || $node instanceof ClassConstFetch)
            && $node->class instanceof Name
            && in_array(strtolower($node->class->toString()), ['self', 'static'], true);

        $hasName = ($isModelCall || $isClassCall) && $node->name instanceof Identifier;
        $name = $hasName ? $node->name->toString() : null;

        if ($name === 'class') {
            return null;
        }

        return $name;
    }

    /**
     * The class's constant of the name; none when it has none.
     */
    private static function constantOf(Class_ $class, string $name): ClassConst|null
    {
        foreach ($class->getConstants() as $statement) {
            foreach ($statement->consts as $constant) {
                if ($constant->name->toString() === $name) {
                    return $statement;
                }
            }
        }

        return null;
    }

    /**
     * Whether a moved method holds a closure that uses $this, which the moved body could no longer reach.
     *
     * @param  list<ClassMethod>  $methods
     * @return bool
     */
    private static function hasClosureOverObject(array $methods): bool
    {
        foreach (TreeFile::findIn($methods, static fn (Node $node): bool => $node instanceof Closure) as $closure) {
            $usesObject = TreeFile::findIn($closure, static fn (Node $node): bool => $node instanceof Variable && $node->name === 'this');

            if ($usesObject !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the moved methods already use the local a clash with the model's variable would be renamed to.
     *
     * @param  list<ClassMethod>  $methods
     * @param  string  $renamed
     * @param  string  $variable
     * @return bool
     */
    private static function isLocalTaken(array $methods, string $renamed, string $variable): bool
    {
        $variables = new NodeFinder()->findInstanceOf($methods, Variable::class);
        $names = array_map(static fn (Variable $node): mixed => $node->name, $variables);

        return in_array($variable, $names, true) && in_array($renamed, $names, true);
    }

    /**
     * The name of the builder's return type, the Data base it gives.
     */
    private static function returnTypeNameOf(ClassMethod $builder): Name
    {
        $type = $builder->returnType;

        if ($type instanceof Name) {
            return $type;
        }

        return new Name('mixed');
    }

    /**
     * Copies of the moved methods that are not static, which take the model as their first value, by name.
     *
     * @param  Class_  $class
     * @param  list<string>  $methods
     * @return array<string, ClassMethod>
     */
    private static function instanceMethodsOf(Class_ $class, array $methods): array
    {
        $copies = [];

        foreach ($methods as $name) {
            $method = $class->getMethod($name);

            if ($method !== null && ! $method->isStatic()) {
                $copies[$name] = NodeCopier::copyOf($method);
            }
        }

        return $copies;
    }

    /**
     * Copies of the moved constants, as the Data class declares them.
     *
     * @param  Class_  $class
     * @param  list<string>  $names
     * @return list<ClassConst>
     */
    private static function movedConstantsOf(Class_ $class, array $names): array
    {
        $copies = [];

        foreach ($class->getConstants() as $statement) {
            foreach ($statement->consts as $constant) {
                if (in_array($constant->name->toString(), $names, true)) {
                    $copy = NodeCopier::copyOf($statement);

                    $copy->consts = [NodeCopier::copyOf($constant)];

                    $copies[] = $copy;
                }
            }
        }

        return $copies;
    }

    /**
     * The builder's body as the Data class's public static from<Model>() method.
     */
    private static function fromMethodOf(ClassMethod $builder, RecordDataContext $context): ClassMethod
    {
        $method = self::rewrittenCopyOf($builder, $context);

        $method->name = new Identifier('from'.ClassNameText::shortName($context->model));
        $method->flags = Modifiers::PUBLIC | Modifiers::STATIC;

        $method->params = [new Param(new Variable($context->variable), type: new FullyQualified($context->model))];

        // The method of the Data class fills in no parent's, unlike the model's.
        $method->attrGroups = array_values(array_filter($method->attrGroups, self::isNoOverride(...)));

        return $method;
    }

    /**
     * Whether the group of attributes is something other than #[Override].
     */
    private static function isNoOverride(AttributeGroup $group): bool
    {
        return $group->attrs[0]->name->getLast() !== 'Override';
    }

    /**
     * A moved method as the Data class's private static method, taking the model first when it was not static.
     */
    private static function movedMethodOf(Class_ $class, string $name, RecordDataContext $context): ClassMethod
    {
        $original = $class->getMethod($name);
        $method = self::rewrittenCopyOf($original ?? new ClassMethod($name), $context);

        $method->flags = Modifiers::PRIVATE | Modifiers::STATIC;

        if (isset($context->instanceMethods[$name])) {
            $model = new Param(new Variable($context->variable), type: new FullyQualified($context->model));

            $method->params = [$model, ...$method->params];
        }

        return $method;
    }

    /**
     * A copy of the method with every class name written whole and its body reaching the model through its variable.
     */
    private static function rewrittenCopyOf(ClassMethod $method, RecordDataContext $context): ClassMethod
    {
        $copy = NodeCopier::copyOf($method);
        $traverser = new NodeTraverser(new RecordDataRewriter($context));
        [$rewritten] = $traverser->traverse([$copy]);

        if ($rewritten instanceof ClassMethod) {
            return $rewritten;
        }

        return $copy;
    }

    /**
     * Adds the members to the Data class, writing the class first when it does not exist.
     *
     * @param  CodebaseTree  $tree
     * @param  string  $folder
     * @param  RecordDataContext  $context
     * @param  string  $short
     * @param  list<Stmt>  $members
     * @return TreeFile
     */
    private function writeDataClass(CodebaseTree $tree, string $folder, RecordDataContext $context, string $short, array $members): TreeFile
    {
        $existing = $tree->classDeclaration($context->data);
        $file = $tree->declaringFileOf($context->data);

        if ($existing instanceof Class_ && $file !== null) {
            $constants = array_values(array_filter($members, static fn (Stmt $member): bool => $member instanceof ClassConst));
            $methods = array_values(array_filter($members, static fn (Stmt $member): bool => ! $member instanceof ClassConst));

            $existing->stmts = [...$constants, ...$existing->stmts, ...$methods];

            self::shortenNames($file, $existing);

            $file->markChanged();

            return $file;
        }

        $class = new Class_($short, [
            'flags' => Modifiers::FINAL,
            'extends' => new FullyQualified($context->base),
            'stmts' => $members,
        ]);

        $class->setDocComment(new Doc("/**\n * {$this->descriptionOf($context)}\n */"));

        $namespace = new Namespace_(new Name(ClassNameText::namespaceOf($context->data)), [$class]);
        $strict = new Declare_([new DeclareItem('strict_types', new Int_(1))]);
        $path = dirname($folder)."/Data/{$short}.php";
        $file = $tree->addFile($path, [$strict, $namespace]);

        self::shortenNames($file, $class);

        return $file;
    }

    /**
     * Imports into the Data file each class the moved methods name only in their doc comments, such as a type in a
     * return tag, as the model's file imports it or as it sits beside the model.
     *
     * @param  CodebaseTree  $tree
     * @param  TreeFile  $modelFile
     * @param  TreeFile  $dataFile
     * @param  list<ClassMethod>  $moved
     * @return void
     */
    private static function importDocumentTypes(CodebaseTree $tree, TreeFile $modelFile, TreeFile $dataFile, array $moved): void
    {
        foreach (self::documentWordsOf($moved) as $word) {
            $alias = strtolower($word);
            $beside = self::classBeside($tree, $modelFile, $word);
            $named = Option::fromArraysValue($modelFile->imports(), $alias)->orElse($beside);
            $taken = $dataFile->imports()[$alias] ?? null;

            foreach ($named as $class) {
                if ($taken === null && ! $dataFile->sharesNamespaceWith($class)) {
                    $dataFile->import($class);
                }
            }
        }
    }

    /**
     * The class of that short name the file's namespace declares; none when it declares none or the file has no
     * namespace.
     *
     * @param  CodebaseTree  $tree
     * @param  TreeFile  $file
     * @param  string  $word
     * @return Option<string>
     */
    private static function classBeside(CodebaseTree $tree, TreeFile $file, string $word): Option
    {
        foreach ($file->namespaceName() as $namespace) {
            $beside = "{$namespace}\\{$word}";

            if ($tree->classDeclaration($beside) !== null) {
                return new Some($beside);
            }
        }

        return new None();
    }

    /**
     * The capitalised words in the tags of the methods' doc comments, each once.
     *
     * @param  list<ClassMethod>  $methods
     * @return list<string>
     */
    private static function documentWordsOf(array $methods): array
    {
        $words = [];

        foreach ($methods as $method) {
            preg_match_all('/@[\\w-]+\\s+([^\\n]*)/', (string) $method->getDocComment()?->getText(), $tags);

            foreach ($tags[1] as $tag) {
                preg_match_all('/(?<![\\\\\\w$])([A-Z][A-Za-z0-9_]*)\\b/', $tag, $names);

                array_push($words, ...$names[1]);
            }
        }

        return array_values(array_unique($words));
    }

    /**
     * The doc comment line of a new Data class.
     */
    private function descriptionOf(RecordDataContext $context): string
    {
        $words = strtolower((string) preg_replace('/(?<!^)[A-Z]/', ' $0', ClassNameText::shortName($context->model)));
        $article = Str::startsWith($words, ['a', 'e', 'i', 'o', 'u']) ? 'An' : 'A';
        $shown = str_ends_with($context->data, 'ReaderData') ? 'as the reader beside its list shows it' : 'as an item of its list';

        return "{$article} {$words} {$shown}, built from the model.";
    }

    /**
     * Writes each whole class name under the node by its short name, importing it, unless the short name is taken.
     */
    private static function shortenNames(TreeFile $file, Node $node): void
    {
        $traverser = new NodeTraverser(new class($file) extends NodeVisitorAbstract
        {
            public function __construct(private readonly TreeFile $file) {}

            /**
             * The short name in place of a whole one, imported unless it sits in the file's namespace.
             */
            #[Override]
            public function leaveNode(Node $node): Name|null
            {
                if (! $node instanceof FullyQualified) {
                    return null;
                }

                $class = $node->toString();
                $short = ClassNameText::shortName($class);
                $taken = $this->file->imports()[strtolower($short)] ?? null;

                if ($taken !== null && $taken !== $class) {
                    return null;
                }

                if (! $this->file->sharesNamespaceWith($class)) {
                    $this->file->import($class);
                }

                return new Name($short);
            }
        });

        $traverser->traverse([$node]);
    }

    /**
     * Makes public each private method and constant the moved code still reads through the model.
     *
     * @param  Class_  $class
     * @param  list<ClassMethod>  $moved
     * @param  list<string>  $methods
     * @param  list<string>  $constants
     */
    private static function publishMembersOnModel(Class_ $class, array $moved, array $methods, array $constants): void
    {
        [$usedMethods, $usedConstants] = self::membersUsedBy($moved);

        foreach (array_diff($usedMethods, $methods) as $name) {
            $method = $class->getMethod($name);

            if ($method !== null && ! $method->isPublic()) {
                $method->flags = ($method->flags & ~Modifiers::VISIBILITY_MASK) | Modifiers::PUBLIC;
            }
        }

        foreach (array_diff($usedConstants, $constants) as $name) {
            $constant = self::constantOf($class, $name);

            if ($constant !== null && ! $constant->isPublic()) {
                $constant->flags = ($constant->flags & ~Modifiers::VISIBILITY_MASK) | Modifiers::PUBLIC;
            }
        }
    }

    /**
     * Takes the moved methods and constants out of the model.
     *
     * @param  Class_  $class
     * @param  list<string>  $methods
     * @param  list<string>  $constants
     */
    private static function removeMembers(Class_ $class, array $methods, array $constants): void
    {
        $kept = [];

        foreach ($class->stmts as $member) {
            if ($member instanceof ClassMethod && in_array($member->name->toString(), $methods, true)) {
                continue;
            }

            if ($member instanceof ClassConst) {
                $consts = array_filter(
                    $member->consts,
                    static fn (Node\Const_ $constant): bool => ! in_array($constant->name->toString(), $constants, true),
                );

                $member->consts = array_values($consts);

                if ($member->consts === []) {
                    continue;
                }
            }

            $kept[] = $member;
        }

        $class->stmts = $kept;
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixtures: a model's reader moves into a new Data class and its list item into the one it has.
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
                        'a model\'s reader moves into a new Data class and its list item into the one it has',
                        new RecordDataWriter(),
                        [
                            'tests/Fixtures/RefactorTools/RecordData/Models/Shelf.php',
                            'tests/Fixtures/RefactorTools/RecordData/Data/ShelfReaderData.php',
                            'tests/Fixtures/RefactorTools/RecordData/Data/ShelfListItemData.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a list item with #[Override] moves into a new Data class without it, built with its own builders',
                        new RecordDataWriter(),
                        ['tests/Fixtures/RefactorTools/RecordDataNew/Models/Crate.php'],
                        ['tests/Fixtures/RefactorTools/RecordDataNew/Data/CrateListItemData.php'],
                    ),
                ];
            }
        };
    }
}
