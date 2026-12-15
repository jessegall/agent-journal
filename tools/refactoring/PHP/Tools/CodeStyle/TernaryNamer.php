<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Generator;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\ParentConnectingVisitor;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\MethodExtraction;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TreeTypeReader;

/**
 * Fixes what TernaryWorkTest finds: turns each ternary on the listed lines into a private method named for its value,
 * where an if returns the plain branch early and the work is then returned. A place the tree cannot name or type is
 * listed on stderr. Given as lines `<file>:<line> [<name>]` of a --list file, the name being optional.
 */
final class TernaryNamer extends RefactorTool implements ArgumentReceiver
{

    // ----------[ Steps ]----------

    /**
     * @param  array<string, list<int>>  $locations  the flagged lines, by file path from the project
     * @param  array<string, string>  $names  a name chosen by hand, by "file:line"
     * @param  string  $root
     */
    public function __construct(
        private readonly array $locations,
        private readonly array $names,
        private readonly string $root,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $locations = [];
        $names = [];

        foreach ($arguments as $line) {
            [$location, $name] = preg_split('/\s+/', trim($line), 2) + [1 => ''];
            [$file, $number] = explode(':', $location) + [1 => '0'];

            $locations[$file][] = (int) $number;

            if ($name !== '') {
                $names[$location] = $name;
            }
        }

        return new self($locations, $names, dirname(__DIR__, 5));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->nameTernaries(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function nameTernaries(CodebaseTree $tree): void
    {
        foreach ($this->flaggedFiles($tree) as $file) {
            $this->rewrite($file);
        }
    }

    /**
     * The files that hold a ternary on a flagged line, each read as the tree holds it.
     *
     * @param  CodebaseTree  $tree
     * @return Generator<mixed, TreeFile>
     */
    private function flaggedFiles(CodebaseTree $tree): Generator
    {
        $lines = array_merge(...array_values($this->locations));

        $holds = static fn (array $statements): bool => new NodeFinder()->findFirst(
            $statements,
            static fn (Node $node): bool => $node instanceof Ternary && in_array($node->getStartLine(), $lines, true),
        ) !== null;

        foreach ($tree->files('?', $holds) as $file) {
            if ($this->linesOf($file) !== []) {
                yield $file;
            }
        }
    }

    /**
     * @param  TreeFile  $file
     * @return list<int>
     */
    private function linesOf(TreeFile $file): array
    {
        $relative = substr($file->path, strlen($this->root) + 1);

        return $this->locations[$relative] ?? [];
    }

    /**
     * The ternaries on the flagged lines that can become a method; with reporting on, those that cannot are named on the error output.
     *
     * @param  TreeFile  $file
     * @param  bool  $isReporting
     * @return list<array<string, mixed>>
     */
    private function sitesIn(TreeFile $file, bool $isReporting = false): array
    {
        $relative = substr($file->path, strlen($this->root) + 1);
        $lines = $this->linesOf($file);
        $finder = new NodeFinder();
        $sites = [];
        $used = [];

        foreach ($finder->findInstanceOf($file->statements, Ternary::class) as $ternary) {
            if (! in_array($ternary->getStartLine(), $lines, true)) {
                continue;
            }

            $location = "{$relative}:{$ternary->getStartLine()}";
            $name = $this->names[$location] ?? self::nameOf($ternary);
            $statement = MethodExtraction::statementOf($ternary);
            $class = MethodExtraction::classOf($ternary);
            $method = MethodExtraction::enclosingMethodOf($ternary);

            $reason = match (true) {
                $name === null => 'no name: name it by hand',
                $ternary->if === null => 'a short ternary: write it out by hand',
                $statement === null => 'not in a statement list: move it by hand',
                $class === null || $method === null => 'not in a class method',
                $finder->findFirstInstanceOf([$ternary], Expr\Assign::class) !== null => 'assigns inside: move it by hand',
                $class->getMethod($name) !== null || MethodExtraction::isInherited($class, $name) => "a method {$name} already exists: name it by hand",
                isset($used[$name]) => 'the name is used twice',
                default => null,
            };

            if ($reason !== null) {
                if ($isReporting) {
                    fwrite(STDERR, "{$location}\t{$reason}\n");
                }

                continue;
            }

            $used[$name] = true;

            $sites[] = [
                'place' => $location,
                'ternary' => $ternary,
                'name' => $name,
                'variables' => MethodExtraction::variablesIn($ternary),
                'statement' => $statement,
                'class' => $class,
                'isStatic' => $method->isStatic() || MethodExtraction::isInStaticClosure($ternary),
            ];
        }

        return $sites;
    }

    /**
     * The method's name: the variable it is assigned to, the array key or the named argument it fills.
     */
    private static function nameOf(Ternary $ternary): string|null
    {
        $parent = $ternary->getAttribute('parent');

        return match (true) {
            $parent instanceof Expr\Assign && $parent->var instanceof Expr\Variable && is_string($parent->var->name) => $parent->var->name,
            $parent instanceof Node\ArrayItem && $parent->key instanceof String_ => self::camelCase($parent->key->value),
            $parent instanceof Arg && $parent->name !== null => $parent->name->toString(),
            default => null,
        };
    }

    /**
     * @param  string  $key
     * @return string|null
     */
    private static function camelCase(string $key): string|null
    {
        $name = lcfirst(str_replace(' ', '', ucwords(str_replace(['_', '-', '.'], ' ', $key))));

        if (preg_match('/^[a-z][A-Za-z0-9]*$/', $name) === 1) {
            return $name;
        }

        return null;
    }

    /**
     * Replaces each ternary of the file whose types the tree gives by a call and adds its method to the class.
     */
    private function rewrite(TreeFile $file): void
    {
        foreach ($this->sitesIn($file, true) as $site) {
            $siteTypes = self::typesOf($site);
            $count = count($site['variables']);
            $missing = array_filter(range(0, $count), static fn (int $location) => ! isset($siteTypes[$location]));

            if ($missing !== []) {
                $unknown = TreeTypeReader::unknownSegmentOf($site, array_key_first($missing));

                fwrite(STDERR, "{$site['place']}\ttyped: the type of {$unknown} cannot be told from the tree\n");

                continue;
            }

            $this->replaceByMethod($file, $site, $siteTypes);
        }
    }

    /**
     * The types of the variables the ternary reads by place, and its value's last; a place the tree cannot type is left out.
     *
     * @param  array<string, mixed>  $site
     * @return array<int, string>
     */
    private static function typesOf(array $site): array
    {
        $types = [];

        foreach ($site['variables'] as $location => $variable) {
            $type = TreeTypeReader::variableTypeOf($variable, $site['ternary'], $site['class']);

            if ($type !== null) {
                $types[$location] = $type;
            }
        }

        $value = TreeTypeReader::valueTypeOf($site['ternary'], $site['class']);

        if ($value !== null) {
            $types[count($site['variables'])] = $value;
        }

        return $types;
    }

    /**
     * @param  TreeFile  $file
     * @param  array<string, mixed>  $site
     * @param  array<int, string>  $siteTypes
     */
    private function replaceByMethod(TreeFile $file, array $site, array $siteTypes): void
    {
        $ternary = $site['ternary'];
        $parameters = [];
        $tags = [];

        foreach ($site['variables'] as $location => $variable) {
            [$native, $documented, $classes] = MethodExtraction::nativeTypeOf($siteTypes[$location]);

            $file->importAll($classes);

            $parameters[] = new Param(new Expr\Variable($variable), null, new Identifier($native));

            if ($documented !== null) {
                $tags[] = "@param  {$documented}  \${$variable}";
            }
        }

        [$returnNative, $returnDocumented, $returnClasses] = MethodExtraction::nativeTypeOf($siteTypes[count($site['variables'])]);

        $file->importAll($returnClasses);

        if ($returnDocumented !== null) {
            $tags[] = "@return {$returnDocumented}";
        }

        $arguments = array_map(static fn (string $variable) => new Arg(new Expr\Variable($variable)), $site['variables']);

        $call = $site['isStatic']
            ? new Expr\StaticCall(new Name('self'), $site['name'], $arguments)
            : new Expr\MethodCall(new Expr\Variable('this'), $site['name'], $arguments);

        $method = self::methodOf($site, $ternary, $parameters, $returnNative, $tags);

        $file->replace($ternary, $call);

        $site['class']->stmts[] = $method;

        new NodeTraverser(new ParentConnectingVisitor())->traverse([$method]);

        $method->setAttribute('parent', $site['class']);

        $file->markChanged();
    }

    /**
     * The private method: an if returns the plain branch early, then the branch that works is returned.
     *
     * @param  array<string, mixed>  $site
     * @param  Ternary  $ternary
     * @param  list<Param>  $parameters
     * @param  string  $returnNative
     * @param  list<string>  $tags
     * @return Stmt\ClassMethod
     */
    private static function methodOf(array $site, Ternary $ternary, array $parameters, string $returnNative, array $tags): Stmt\ClassMethod
    {
        // The plain branch returns early; where both branches work, they keep the order they were written in.
        $isIfPlain = ! self::holdsCallWithArguments($ternary->if) || self::holdsCallWithArguments($ternary->else);
        $plain = $isIfPlain ? $ternary->if : $ternary->else;
        $work = $isIfPlain ? $ternary->else : $ternary->if;
        $condition = $isIfPlain ? $ternary->cond : self::negated($ternary->cond);
        $flags = Modifiers::PRIVATE | ($site['isStatic'] ? Modifiers::STATIC : 0);

        $method = new Stmt\ClassMethod($site['name'], [
            'flags' => $flags,
            'params' => $parameters,
            'returnType' => new Identifier($returnNative),
            'stmts' => [
                new Stmt\If_($condition, ['stmts' => [new Stmt\Return_($plain)]]),
                new Stmt\Return_($work),
            ],
        ]);

        if ($tags !== []) {
            $method->setDocComment(new Doc("/**\n * ".implode("\n * ", $tags)."\n */"));
        }

        return $method;
    }

    /**
     * @param  Expr  $value
     * @return bool
     */
    private static function holdsCallWithArguments(Expr $value): bool
    {
        $found = new NodeFinder()->findFirst([$value], static fn (Node $node) => $node instanceof Expr\CallLike
            && ! $node->isFirstClassCallable() && $node->getArgs() !== []);

        return $found !== null;
    }

    /**
     * The condition turned around, kept in the words it was written in where an operator has an opposite.
     */
    private static function negated(Expr $condition): Expr
    {
        $opposites = [
            BinaryOp\Identical::class => BinaryOp\NotIdentical::class,
            BinaryOp\NotIdentical::class => BinaryOp\Identical::class,
            BinaryOp\Equal::class => BinaryOp\NotEqual::class,
            BinaryOp\NotEqual::class => BinaryOp\Equal::class,
            BinaryOp\Smaller::class => BinaryOp\GreaterOrEqual::class,
            BinaryOp\SmallerOrEqual::class => BinaryOp\Greater::class,
            BinaryOp\Greater::class => BinaryOp\SmallerOrEqual::class,
            BinaryOp\GreaterOrEqual::class => BinaryOp\Smaller::class,
        ];

        return match (true) {
            isset($opposites[$condition::class]) => new $opposites[$condition::class]($condition->left, $condition->right),
            // Both sides turned around, so the condition reads plainly: not (a and b) is (not a) or (not b).
            $condition instanceof BinaryOp\BooleanAnd => new BinaryOp\BooleanOr(self::negated($condition->left), self::negated($condition->right)),
            $condition instanceof BinaryOp\BooleanOr => new BinaryOp\BooleanAnd(self::negated($condition->left), self::negated($condition->right)),
            $condition instanceof Expr\BooleanNot => $condition->expr,
            default => new Expr\BooleanNot($condition),
        };
    }

    // ----------[ Tests ]----------

    /**
     * A flagged ternary assigned to a variable becomes a private method named for it; a short ternary, a ternary
     * with nothing to name it by and a line nobody flagged stay as written. Nothing is written.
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
                        'A ternary assigned to a variable becomes a method named for it, and a ternary on another line stays.',
                        TernaryNamer::fromArguments(['tests/Fixtures/RefactorTools/NameTernaries/Greeter.php:14']),
                        [
                            'tests/Fixtures/RefactorTools/NameTernaries/Greeter.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'A short ternary and a ternary with nothing to name it by stay as written.',
                        TernaryNamer::fromArguments([
                            'tests/Fixtures/RefactorTools/NameTernaries/Keeper.php:14',
                            'tests/Fixtures/RefactorTools/NameTernaries/Keeper.php:21',
                        ]),
                        [
                            'tests/Fixtures/RefactorTools/NameTernaries/Keeper.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'A name given with the line names a ternary that has none.',
                        TernaryNamer::fromArguments(['tests/Fixtures/RefactorTools/NameTernaries/Shouter.php:14 greeting']),
                        [
                            'tests/Fixtures/RefactorTools/NameTernaries/Shouter.php',
                        ],
                    ),
                ];
            }
        };
    }
}
