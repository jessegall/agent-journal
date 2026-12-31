<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use App\Engine\Bus\CommandHandler;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\ElseIf_;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\UseItem;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Architecture\Support\HandedRead;
use Tests\Architecture\Support\HandedReadReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Models\HandedReadMover;

/**
 * A model reads what it can read itself: a list a public method of it takes only to check a rule lets a caller skip the
 * rule, and a record or a list a command handler reads with a query of its own domain's model only to hand it in is a
 * second answer to what the model can read. A list counts when it is handed to any call, a record or an Option when it
 * is handed to a method of the model it was read from. A read by ids, the records a command names, and values from
 * outside the database, such as a Docker report, stay. Each fault is "path:line<TAB>...".
 *
 * @extends CodeValidator<string>
 */
final readonly class CheckedRecordsValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'checked-records:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Support/HandedReadReader.php')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = ltrim(substr($file->path, strlen(base_path())), '/');
        $imports = self::importsOf($file);
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            if ($name !== '' && ParsedFile::extendsType($name, CommandHandler::class)) {
                $faults = [...$faults, ...self::handedReadsOf($class, $relative)];
            }

            if ($name === '' || ! ParsedFile::extendsType($name, Model::class)) {
                continue;
            }

            foreach ($class->getMethods() as $method) {
                if ($method->isPublic() && $method->name->toString() !== '__construct') {
                    $faults = [...$faults, ...self::faultsOf($class, $method, $relative, $imports)];
                }
            }
        }

        return $faults;
    }

    /**
     * @param  array<string, list<string>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $faults = array_merge([], ...array_values($facts));

        sort($faults);

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A model reads what it can read itself: other rows of its own model, its children and its relations. Its methods take only the records the command names or it works on, another domain\'s answers, values from outside the database and the Data of the change; a list a model takes only to check a rule, or a record or a list a handler reads with a query only to hand it to the model, is read by the model itself. Read it there and drop the parameter and its arguments: php tools/refactor handed-reads --apply moves a handler\'s read whose values the model method is handed.';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new HandedReadMover();
    }

    /**
     * Each list the method takes only to check, but for values from outside the database.
     *
     * @param  Class_  $class
     * @param  ClassMethod  $method
     * @param  string  $relative
     * @param  array<string, string>  $imports
     * @return list<string>
     */
    private static function faultsOf(Class_ $class, ClassMethod $method, string $relative, array $imports): array
    {
        $prefix = ($class->name?->toString() ?? '').'::'.$method->name->toString();
        $faults = [];

        foreach ($method->params as $parameter) {
            $name = $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : '';

            if ($name === '' || ! self::isList($parameter)) {
                continue;
            }

            $element = self::elementOf($method, $name);

            if (self::isOnlyChecked($method, $name) && ! self::isOutsideValue($class, $element, $imports)) {
                $faults[] = "{$relative}:{$parameter->getStartLine()}\t{$prefix} takes {$name} only to check it";
            }
        }

        return $faults;
    }

    /**
     * Each record or list a method of the handler reads with a query of a model of its own domain and hands in.
     *
     * @param  Class_  $handler
     * @param  string  $relative
     * @return list<string>
     */
    private static function handedReadsOf(Class_ $handler, string $relative): array
    {
        $domain = self::domainOf($handler->namespacedName?->toString() ?? '');
        $faults = [];

        foreach ($handler->getMethods() as $method) {
            $prefix = ($handler->name?->toString() ?? '').'::'.$method->name->toString();
            $reads = HandedReadReader::readsIn($method, self::startsModelQuery(...));

            foreach ($reads as $read) {
                if (self::domainOf($read->model) === $domain && self::isHanded($method, $read, $reads)) {
                    $faults[] = "{$relative}:{$read->assign->getStartLine()}\t{$prefix} reads {$read->variable} with a query to hand it in";
                }
            }
        }

        return $faults;
    }

    /**
     * Whether the handler hands the read on: a list to any call beside a query, a record or an Option to a method of
     * the model it was read from.
     *
     * @param  ClassMethod  $method
     * @param  HandedRead  $read
     * @param  list<HandedRead>  $reads
     * @return bool
     */
    private static function isHanded(ClassMethod $method, HandedRead $read, array $reads): bool
    {
        if ($read->isList) {
            return self::isHandedOn($method, $read->variable);
        }

        return HandedReadReader::handingCallOf($method, $read, $reads, self::isModelMethod(...)) !== null;
    }

    /**
     * The namespace of the domain or engine part a class belongs to: Domain\<Name>, Domain\Core\<Name>,
     * App\Engine\<Name>, or the fixture folder a fixture stands in.
     */
    private static function domainOf(string $class): string
    {
        $isDeep = str_starts_with($class, 'Domain\\Core\\')
            || str_starts_with($class, 'App\\Engine\\')
            || str_starts_with($class, 'Tests\\Fixtures\\');

        $depth = $isDeep ? 3 : 2;
        $names = explode('\\', $class);

        return implode('\\', array_slice($names, 0, $depth));
    }

    /**
     * Whether the node starts a query of a model: Model::query(), or a scope or a builder method called on the model's
     * class, which the model forwards to a new query.
     */
    private static function startsModelQuery(Node $node): bool
    {
        $class = $node instanceof StaticCall && $node->class instanceof Name ? DomainDependencyReader::fullNameOf($node->class) : '';
        $method = $node instanceof StaticCall && $node->name instanceof Identifier ? $node->name->toString() : '';

        if ($class === '' || $method === '' || ! ParsedFile::matchesType($class, Model::class)) {
            return false;
        }

        /**
         * @var class-string $class
         */
        return self::isQueryMethod($class, $method);
    }

    /**
     * Whether a call of the model's method on its class reads a query: query itself, or a method that is not static,
     * such as a scope, or that the model does not declare, such as where.
     *
     * @param  class-string  $model
     * @param  string  $method
     * @return bool
     */
    private static function isQueryMethod(string $model, string $method): bool
    {
        $reflector = ParsedFile::reflectionOf($model);

        return $method === HandedReadReader::QUERY
            || ! $reflector->hasMethod($method)
            || ! $reflector->method($method)->isStatic();
    }

    /**
     * Whether the model declares the method itself, or a type of the project it stands on does, rather than Eloquent.
     *
     * @param  class-string  $model
     * @param  string  $method
     * @return bool
     */
    private static function isModelMethod(string $model, string $method): bool
    {
        $reflector = ParsedFile::reflectionOf($model);

        return $reflector->hasMethod($method) && ! str_starts_with($reflector->declaringClassOf($method), 'Illuminate\\');
    }

    /**
     * Whether the variable is handed to a call as one of its arguments, other than a call of a query, such as a scope.
     */
    private static function isHandedOn(ClassMethod $method, string $name): bool
    {
        $calls = NodeIndex::findOfTypes(
            $method->stmts ?? [],
            [Node\Expr\MethodCall::class, Node\Expr\StaticCall::class],
            self::isCallBesideQuery(...),
        );

        foreach ($calls as $call) {
            if (! $call instanceof MethodCall && ! $call instanceof StaticCall) {
                continue;
            }

            foreach ($call->getArgs() as $argument) {
                if (self::isVariableNamed($argument->value, $name)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Whether the node is a call of a method with arguments, static or not, that is no step of a query.
     *
     * @param  Node  $node
     * @return bool
     *
     * @phpstan-assert-if-true MethodCall|StaticCall $node
     */
    private static function isCallBesideQuery(Node $node): bool
    {
        $isCall = ($node instanceof MethodCall || $node instanceof StaticCall)
            && ! $node->isPartialFunctionApplication();
        $isQueryStep = $node instanceof MethodCall && NodeIndex::findOfTypes($node->var, [Node\Expr\StaticCall::class], self::startsModelQuery(...)) !== [];

        return $isCall && ! $isQueryStep;
    }

    /**
     * The short name of what the parameter's list holds, from the method's doc comment; empty when it says none.
     */
    private static function elementOf(ClassMethod $method, string $name): string
    {
        $comment = $method->getDocComment()?->getText() ?? '';
        $pattern = '/@param\s+[^$\n]*?(\w+)>\s+\$'.$name.'\b/';

        if (self::regexMatch($pattern, $comment, $matches) === 1) {
            return $matches[1];
        }

        return '';
    }

    /**
     * Whether the list holds values from outside the database: a class, imported or of the model's own namespace, that
     * is no model.
     *
     * @param  Class_  $model
     * @param  string  $element
     * @param  array<string, string>  $imports
     * @return bool
     */
    private static function isOutsideValue(Class_ $model, string $element, array $imports): bool
    {
        $namespace = $model->namespacedName?->slice(0, -1)?->toString() ?? '';
        $class = $imports[$element] ?? "{$namespace}\\{$element}";

        return $element !== '' && ParsedFile::isLoadable($class) && ! ParsedFile::matchesType($class, Model::class);
    }

    /**
     * The classes the file imports, by the short name they go by.
     *
     * @param  ParsedFile  $file
     * @return array<string, string>
     */
    private static function importsOf(ParsedFile $file): array
    {
        $imports = [];

        foreach (NodeIndex::findInstanceOf($file->statements, UseItem::class) as $item) {
            $imports[$item->getAlias()->toString()] = $item->name->toString();
        }

        return $imports;
    }

    /**
     * Whether the parameter holds a list: an array, an iterable or a collection.
     */
    private static function isList(Param $parameter): bool
    {
        $type = $parameter->type;

        if ($type instanceof Identifier) {
            return in_array($type->toLowerString(), ['array', 'iterable'], true);
        }

        return $type instanceof Name
            && ParsedFile::matchesType(DomainDependencyReader::fullNameOf($type), Collection::class);
    }

    /**
     * Whether the method reads the variable, and reads it only in a condition or as an argument of an assert call.
     */
    private static function isOnlyChecked(ClassMethod $method, string $name): bool
    {
        $statements = $method->stmts ?? [];
        $uses = count(NodeIndex::findOfTypes(
            $statements,
            [Node\Expr\Variable::class],
            self::isVariableNamed(?, $name),
        ));
        $refusals = 0;

        foreach (self::conditionNodes($statements) as $condition) {
            $refusals += count(NodeIndex::findOfTypes(
                $condition,
                [Node\Expr\Variable::class],
                self::isVariableNamed(?, $name),
            ));
        }

        return $uses > 0 && $refusals === $uses;
    }

    /**
     * The parts of the statements that only check: the conditions of ifs and ternaries and the arguments of assert calls.
     *
     * @param  array<Node\Stmt>  $statements
     * @return list<Node>
     */
    private static function conditionNodes(array $statements): array
    {
        $names = [];

        foreach (NodeIndex::findOfTypes(
            $statements,
            [
                Node\Expr\MethodCall::class,
                Node\Expr\StaticCall::class,
                Node\Stmt\If_::class,
                Node\Stmt\ElseIf_::class,
                Node\Expr\Ternary::class,
            ],
            self::refusals(...),
        ) as $node) {
            $names = [...$names, ...self::conditionNodesOf($node)];
        }

        return $names;
    }

    /**
     * Whether the node checks something: an if, an elseif, a ternary or a call of a method named assert.
     */
    private static function refusals(Node $node): bool
    {
        $isAssert = ($node instanceof MethodCall || $node instanceof StaticCall)
            && $node->name instanceof Identifier
            && str_starts_with($node->name->toString(), 'assert');

        return $isAssert || $node instanceof If_ || $node instanceof ElseIf_ || $node instanceof Ternary;
    }

    /**
     * The part of a checking node that holds what it checks.
     *
     * @param  Node  $node
     * @return list<Node>
     */
    private static function conditionNodesOf(Node $node): array
    {
        if ($node instanceof MethodCall || $node instanceof StaticCall) {
            if ($node->isPartialFunctionApplication()) {
                return [];
            }

            return array_values($node->getArgs());
        }

        if ($node instanceof If_ || $node instanceof ElseIf_ || $node instanceof Ternary) {
            return [$node->cond];
        }

        return [];
    }

    /**
     * Whether the node is the variable of the name.
     */
    private static function isVariableNamed(Node $node, string $name): bool
    {
        return $node instanceof Variable && $node->name === $name;
    }

    // ----------[ Tests ]----------

    /**
     * A list a model takes only to check a rule is found.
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
                        'a list a model only checks, or a list a handler reads with a query to hand in, is found; a list it stores, attaches, a report from outside or a list the command names is kept',
                        ['tests/Fixtures/CheckedRecordsValidator'],
                        [
                            "tests/Fixtures/CheckedRecordsValidator/Lock.php:11\tLock::create takes heldLocks only to check it",
                            "tests/Fixtures/CheckedRecordsValidator/Lock.php:32\tLock::extend takes others only to check it",
                            "tests/Fixtures/CheckedRecordsValidator/LockHandler.php:16\tLockHandler::handle reads others with a query to hand it in",
                        ],
                    ),
                    new FixtureCase(
                        'a record or an Option a handler reads with a query or a scope and hands to its model is found and moved into the model when the model method is handed what the read takes; a read by ids, or one handed to another class, is kept',
                        ['tests/Fixtures/HandedReads'],
                        [
                            "tests/Fixtures/HandedReads/MarkHandler.php:13\tMarkHandler::handle reads newer with a query to hand it in",
                            "tests/Fixtures/HandedReads/MarkHandler.php:22\tMarkHandler::handle reads previous with a query to hand it in",
                            "tests/Fixtures/HandedReads/MarkHandler.php:25\tMarkHandler::handle reads written with a query to hand it in",
                        ],
                        leftAfterTool: [
                            "tests/Fixtures/HandedReads/MarkHandler.php:13\tMarkHandler::handle reads newer with a query to hand it in",
                        ],
                    ),
                ];
            }
        };
    }
}
