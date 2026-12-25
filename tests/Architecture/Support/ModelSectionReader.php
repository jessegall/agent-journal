<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Nop;
use PhpParser\Node\UnionType;
use PhpParser\NodeFinder;
use RuntimeException;

/**
 * What the model section rules share: where each model method belongs, the faults of the sections of a model and
 * the sort that puts its methods in their sections.
 */
final class ModelSectionReader
{
    /**
     * The sections a method is placed in by what it is, never kept in because it sits there.
     */
    public const array BY_VALIDATIONS = ['Predicates', 'Getters', 'Accessors', 'Asserts'];

    public const array SECTIONS = [
        'Accessors',
        'Constructors',
        'Mutations',
        'Relations',
        'Predicates',
        'Getters',
        'Asserts',
        'Internals',
        'Scopes',
    ];

    /**
     * The sections a method's kind decides wherever it stands: a method whose kind names one of them goes there.
     */
    private const array TYPE_SECTIONS = ['Mutations', 'Predicates', 'Getters', 'Relations', 'Internals', 'Scopes'];

    public const array RELATIONS = [
        'BelongsTo',
        'BelongsToMany',
        'HasMany',
        'HasOne',
        'HasManyThrough',
        'HasOneThrough',
        'MorphTo',
        'MorphMany',
        'MorphOne',
        'MorphToMany',
        'MorphedByMany',
    ];

    public const string MARKER_ANYWHERE = '/^[ \t]*\/\/ -+\[ (\w+) \]-+[ \t]*$/m';

    /**
     * A model raising its event, or writing through a setter or child maker its relation API generates.
     */
    public const string RAISES = '/->raise\(|->(assign|create)[A-Z]\w*\(/';

    public const string ITEM_WRITES = '/(->|parent::)(save|update|delete|forceDelete|increment|decrement|forceFill|fill|touch|push|restore)\(/';

    /**
     * Making a record: a model's static constructor, such as ProjectCheckout::create(...), or adding a child.
     */
    public const string RECORD_MAKES = '/\b[A-Z]\w*::create\w*\(|->add[A-Z]\w*\(/';

    /**
     * Whether a method is an accessor: it returns an Attribute, whatever its visibility.
     */
    public static function isAccessor(ClassMethod $method): bool
    {
        return $method->returnType instanceof Name && $method->returnType->getLast() === 'Attribute';
    }

    /**
     * The last part of a method's declared return type: a class's short name or a built-in type; none when it declares
     * none or a union.
     */
    public static function returnedName(ClassMethod $method): string
    {
        if ($method->returnType instanceof Name) {
            return $method->returnType->getLast();
        }

        if ($method->returnType instanceof Identifier) {
            return $method->returnType->toLowerString();
        }

        return '';
    }

    /**
     * Whether a method answers yes or no: its declared return type is bool.
     */
    private static function returnsBool(ClassMethod $method): bool
    {
        return $method->returnType instanceof Identifier && $method->returnType->toLowerString() === 'bool';
    }

    /**
     * Whether a method's declared type is a string, an int or a float, with or without null: what a calculation gives.
     */
    public static function returnsScalar(ClassMethod $method): bool
    {
        $type = $method->returnType instanceof NullableType ? $method->returnType->type : $method->returnType;
        $pieces = $type instanceof UnionType ? $type->types : [$type];
        $names = array_map(fn (mixed $piece) => $piece instanceof Identifier ? $piece->toLowerString() : '', $pieces);
        $scalars = array_diff($names, ['null']);

        $isScalar = fn (string $name) => in_array($name, ['string', 'int', 'float'], true);

        return $scalars !== [] && array_all($scalars, $isScalar);
    }

    /**
     * Whether a method sits above the sections, before the Constructors divider: the casts and the boot hooks, so the
     * divider stands right above the first constructor.
     */
    private static function isPreamble(ClassMethod $method): bool
    {
        return in_array($method->name->toString(), ['casts', 'boot', 'booted'], true);
    }

    /**
     * The section a method belongs in, read from its name, visibility, return type and what its body does.
     */
    public static function sectionOf(ClassMethod $method, string $body): string
    {
        $name = $method->name->toString();
        $returns = self::returnedName($method);
        $isScope = str_starts_with($name, 'scope') || str_contains($body, '#[Scope]');

        return match (true) {
            $isScope => 'Scopes',
            self::isAccessor($method) => 'Accessors',
            in_array($returns, self::RELATIONS, true) => 'Relations',
            str_starts_with($name, 'assert') => 'Asserts',
            ! $method->isPublic() => 'Internals',
            ModelClassReader::narrowsHandedQuery($method) => 'Scopes',
            $method->isStatic() && self::makesModel($returns, $body) => 'Constructors',
            in_array($returns, ['void', 'never'], true) || self::writesOrRaises($body) => 'Mutations',
            self::returnsBool($method) => 'Predicates',
            default => 'Getters',
        };
    }

    /**
     * Whether a static method makes the model: it gives back its own class, or its body makes one.
     */
    private static function makesModel(string $returns, string $body): bool
    {
        return $returns === 'self' || preg_match(ModelClassReader::ITEM_MAKES, $body) === 1;
    }

    /**
     * The offset where a method's text starts: its first comment, or the method itself.
     */
    public static function startOf(ClassMethod $method): int
    {
        $comments = $method->getComments();

        if ($comments === []) {
            return $method->getStartFilePos();
        }

        return $comments[0]->getStartFilePos();
    }

    /**
     * A method's text without the section markers above it, and with its leading indentation.
     */
    private static function textOf(string $source, ClassMethod $method): string
    {
        $start = self::startOf($method);
        $lineStart = strrpos(substr($source, 0, $start), "\n") + 1;
        $text = substr($source, $lineStart, $method->getEndFilePos() + 1 - $lineStart);

        $lines = array_filter(
            explode("\n", $text),
            fn (string $line) => preg_match(SectionFaultFinder::MARKER, $line) !== 1,
        );

        return trim(implode("\n", $lines), "\n");
    }

    /**
     * The model's constructors: its public static methods under the Constructors marker.
     *
     * @param  string  $source
     * @param  Class_  $class
     * @return list<ClassMethod>
     */
    private static function constructorsOf(string $source, Class_ $class): array
    {
        $marked = self::markedSections($source);

        $methods = array_filter(
            $class->getMethods(),
            fn (ClassMethod $method) => $method->isPublic() && $method->isStatic()
                && self::currentSectionOf($marked, $method) === 'Constructors',
        );

        return array_values($methods);
    }

    /**
     * The model's row builders that only one constructor of the model calls, once, as [line, builder, constructor]: such
     * a builder is inlined into that constructor, unless something outside the model calls it.
     *
     * @param  string  $source
     * @param  Class_  $class
     * @return list<array{0: int, 1: string, 2: string}>
     */
    public static function builderCandidates(string $source, Class_ $class): array
    {
        $constructors = array_map(
            fn (ClassMethod $method) => $method->name->toString(),
            self::constructorsOf($source, $class),
        );

        $callers = [];

        foreach ($class->getMethods() as $caller) {
            foreach (new NodeFinder()->findInstanceOf($caller->stmts ?? [], StaticCall::class) as $call) {
                $isLocal = $call->class instanceof Name && in_array($call->class->toLowerString(), [
                    'self',
                    'static',
                ], true);

                if ($isLocal && $call->name instanceof Identifier) {
                    $callers[$call->name->toString()][] = $caller->name->toString();
                }
            }
        }

        $candidates = [];

        foreach ($class->getMethods() as $method) {
            $name = $method->name->toString();
            $selfCallers = $callers[$name] ?? [];

            $body = substr(
                $source,
                $method->getStartFilePos(),
                $method->getEndFilePos() + 1 - $method->getStartFilePos(),
            );

            $isBuilder = $method->isStatic() && preg_match(ModelClassReader::ITEM_MAKES, $body) === 1;

            if (! $isBuilder || count($selfCallers) !== 1) {
                continue;
            }

            if (in_array($selfCallers[0], $constructors, true) && $selfCallers[0] !== $name) {
                $candidates[] = [$method->getStartLine(), $name, $selfCallers[0]];
            }
        }

        return $candidates;
    }

    /**
     * Whether a statement calls an assert: the model's own ($this->assertX(...), self::assertX(...), static::assertX(...))
     * or one of a model it was handed ($account->assertX(...)).
     */
    private static function isModelAssertion(Node\Stmt $statement): bool
    {
        $call = $statement instanceof Node\Stmt\Expression ? $statement->expr : null;

        $isAssertCall = $call instanceof MethodCall && $call->var instanceof Node\Expr\Variable
            || $call instanceof StaticCall && $call->class instanceof Name && in_array($call->class->toLowerString(), [
                'self',
                'static',
            ], true);

        return $isAssertCall && $call->name instanceof Identifier && str_starts_with($call->name->toString(), 'assert');
    }

    /**
     * The arguments of the assert a statement calls; none when it calls none.
     *
     * @param  Node\Stmt  $statement
     * @return array<Node\Arg>
     */
    private static function assertedArgumentsOf(Node\Stmt $statement): array
    {
        $call = $statement instanceof Node\Stmt\Expression ? $statement->expr : null;
        $isCall = $call instanceof MethodCall || $call instanceof StaticCall;

        if ($isCall && self::isModelAssertion($statement)) {
            return $call->getArgs();
        }

        return [];
    }

    /**
     * The read a statement binds, as the name of its variable, when it reads one row that may be missing: ->first() or
     * ->find(...); null for any other statement.
     */
    private static function readItemOf(Node\Stmt $statement): string|null
    {
        $assign = $statement instanceof Node\Stmt\Expression ? $statement->expr : null;
        $read = $assign instanceof Node\Expr\Assign ? $assign->expr : null;

        $isRecordRead = $read instanceof MethodCall && $read->name instanceof Identifier
            && in_array($read->name->toString(), ['first', 'find'], true);

        if ($isRecordRead && $assign->var instanceof Node\Expr\Variable && is_string($assign->var->name)) {
            return $assign->var->name;
        }

        return null;
    }

    /**
     * Whether a statement fails the read for its absence: hands the variable to an assert, or throws when it is null.
     */
    private static function judgesAbsence(Node\Stmt $statement, string $variable): bool
    {
        $handed = array_any(
            self::assertedArgumentsOf($statement),
            fn (
                Node\Arg $argument,
            ) => $argument->value instanceof Node\Expr\Variable && $argument->value->name === $variable,
        );

        $throws = $statement instanceof Node\Stmt\If_
            && array_any($statement->stmts, fn (Node $node) => $node instanceof Node\Stmt\Expression && $node->expr instanceof Node\Expr\Throw_);

        $compared = $throws && new NodeFinder()->findFirst([
            $statement->cond,
        ], fn (Node $node) => $node instanceof Node\Expr\BinaryOp\Identical
            && ($node->left instanceof Node\Expr\Variable && $node->left->name === $variable || $node->right instanceof Node\Expr\Variable && $node->right->name === $variable)
            && ($node->left instanceof Node\Expr\ConstFetch || $node->right instanceof Node\Expr\ConstFetch)) !== null;

        return $handed || $compared;
    }

    /**
     * The faults of the model's asserts as "line<TAB>fault": an assert guards a
     * precondition, so it never takes a nullable model; a method calls its own asserts before its work; and a row read
     * that is judged for absence right after it is a firstOr or findOr that fails with the exception's throwing().
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function assertFaultsOf(Class_ $class): array
    {
        $faults = [];

        foreach ($class->getMethods() as $method) {
            $name = $method->name->toString();

            foreach (str_starts_with($name, 'assert') ? $method->params : [] as $parameter) {
                $types = $parameter->type instanceof UnionType ? $parameter->type->types : [$parameter->type];

                $isNullable = $parameter->type instanceof NullableType
                    || array_any($types, fn ($type) => $type instanceof Identifier && $type->toLowerString() === 'null');

                $inner = $parameter->type instanceof NullableType ? [$parameter->type->type] : $types;
                $takesModel = array_any($inner, fn ($type) => $type instanceof Name);

                if ($isNullable && $takesModel && $parameter->var instanceof Node\Expr\Variable && is_string(
                    $parameter->var->name,
                )) {
                    $faults[] = "{$method->getStartLine()}\tassert {$name} takes the nullable \${$parameter->var->name}: an assert guards a"
                        .' precondition, so read the row with firstOr or findOr instead';
                }
            }

            $statements = array_values($method->stmts ?? []);
            $hasWorked = false;

            foreach ($statements as $at => $statement) {
                $record = self::readItemOf($statement);
                $next = $statements[$at + 1] ?? null;

                if ($record !== null && $next !== null && self::judgesAbsence($next, $record)) {
                    $faults[] = "{$statement->getStartLine()}\tmethod {$name} reads \${$record} and then judges it for absence: read it"
                        .' with firstOr or findOr and the exception\'s throwing()';
                }

                // An assert of what a call returned checks that call, not a precondition.
                $validatesACall = array_any(
                    self::assertedArgumentsOf($statement),
                    fn (Node\Arg $argument) => $argument->value instanceof Node\Expr\CallLike,
                );

                if (self::isModelAssertion($statement) && ! $validatesACall && $hasWorked) {
                    $faults[] = "{$statement->getStartLine()}\tmethod {$name} calls an assert after its work: call each assert first";
                }

                $isBinding = $statement instanceof Node\Stmt\Expression && $statement->expr instanceof Node\Expr\Assign
                    && $statement->expr->var instanceof Node\Expr\Variable && $statement->expr->var->name !== 'this';

                // A leave-early guard (if (...) { return ...; }) decides that nothing is to be done, and one that only throws
                // is a refusal like an assert: neither is work.
                $isGuard = $statement instanceof Node\Stmt\If_ && $statement->else === null && $statement->elseifs === []
                    && array_all($statement->stmts, self::leavesEarly(...));

                $hasWorked = $hasWorked || ! self::isModelAssertion($statement) && ! $isBinding && ! $isGuard || $validatesACall;
            }
        }

        return $faults;
    }

    /**
     * Whether the statement leaves the method at once: a return, or a throw.
     */
    private static function leavesEarly(Node $statement): bool
    {
        return $statement instanceof Node\Stmt\Return_
            || $statement instanceof Node\Stmt\Expression && $statement->expr instanceof Node\Expr\Throw_;
    }

    /**
     * A constructor that writes a batch through insertRecords returns the ids it wrote. None for any other method.
     */
    private static function batchFaultOf(ClassMethod $method, string|null $section = null): string|null
    {
        if ($section !== 'Constructors' || ! $method->isPublic() || ! $method->isStatic()) {
            return null;
        }

        $isBatch = new NodeFinder()->findFirst($method->stmts ?? [], fn (Node $node) => $node instanceof StaticCall
            && $node->name instanceof Identifier && $node->name->toString() === 'insertRecords') !== null;

        $givesIds = $method->returnType instanceof Identifier && $method->returnType->toString() === 'array';

        if ($isBatch && ! $givesIds) {
            return "batch constructor {$method->name->toString()} returns the ids of the rows it wrote, as an array";
        }

        return null;
    }

    /**
     * Whether the method fills in a parent's method, whose shape the parent sets.
     */
    private static function isOverride(ClassMethod $method): bool
    {
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === 'Override') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Why a method does not belong in the section it sits in: a predicate answers yes or no, a getter gives a value.
     */
    private static function lookFaultOf(ClassMethod $method, string $section): string|null
    {
        $name = $method->name->toString();
        $isRecordReply = $method->isPublic();

        if (self::isAccessor($method) || self::isOverride($method)) {
            return null;
        }

        if ($section === 'Predicates' && (! $isRecordReply || ! self::returnsBool($method))) {
            return "method {$name} answers no yes or no, so it does not belong in Predicates";
        }

        $returnsNothing = $method->returnType instanceof Identifier
            && in_array($method->returnType->toLowerString(), ['void', 'never'], true);

        if ($section === 'Getters' && (! $isRecordReply || self::returnsBool($method) || $returnsNothing)) {
            return "method {$name} gives no value, so it does not belong in Getters";
        }

        return null;
    }

    /**
     * Whether the text saves, deletes, makes or otherwise writes a record, or raises an event.
     */
    private static function writesOrRaises(string $body): bool
    {
        return preg_match(self::ITEM_WRITES, $body) === 1 || preg_match(self::RAISES, $body) === 1
            || preg_match(self::RECORD_MAKES, $body) === 1;
    }

    /**
     * The methods of the class that write a record or raise an event, themselves or through another method of the class
     * that does, by name.
     *
     * @param  string  $source
     * @param  Class_  $class
     * @return array<string, true>
     */
    public static function writersOf(string $source, Class_ $class): array
    {
        $bodies = [];

        foreach ($class->getMethods() as $method) {
            $start = self::startOf($method);

            $bodies[$method->name->toString()] = substr($source, $start, $method->getEndFilePos() + 1 - $start);
        }

        $writers = array_fill_keys(array_keys(array_filter($bodies, self::writesOrRaises(...))), true);

        do {
            $found = count($writers);

            foreach ($bodies as $name => $body) {
                foreach (array_keys($writers) as $writer) {
                    if (! isset($writers[$name]) && preg_match(
                        '/(->|::)'.preg_quote((string) $writer, '/').'\(/',
                        $body,
                    ) === 1) {
                        $writers[$name] = true;
                    }
                }
            }
        } while (count($writers) > $found);

        return $writers;
    }

    /**
     * The names of the public methods of the class that write a record or raise an event, the ones another model's
     * mutation can call: every instance method, and a static one that gives nothing back, as any other makes a record.
     *
     * @param  string  $source
     * @param  Class_  $class
     * @return list<string>
     */
    public static function publicWritersOf(string $source, Class_ $class): array
    {
        $writers = self::writersOf($source, $class);
        $names = [];

        foreach ($class->getMethods() as $method) {
            $name = $method->name->toString();

            $makesRecord = $method->isStatic() && self::returnedName($method) !== 'void';

            if ($method->isPublic() && ! $makesRecord && isset($writers[$name])) {
                $names[] = $name;
            }
        }

        return $names;
    }

    /**
     * Each method standing in Mutations that writes nothing itself, with the names of the methods it calls, so a call of
     * another model's writer can still count.
     *
     * @param  string  $source
     * @param  Class_  $class
     * @return list<array{int, string, list<string>}>
     */
    public static function mutationsWritingNothingOf(string $source, Class_ $class): array
    {
        $writers = self::writersOf($source, $class);
        $marked = self::markedSections($source);
        $found = [];

        foreach ($class->getMethods() as $method) {
            $name = $method->name->toString();

            if (isset($writers[$name]) || self::currentSectionOf($marked, $method) !== 'Mutations') {
                continue;
            }

            $found[] = [$method->getStartLine(), $name, self::reachedCallsOf($source, $class, $name)];
        }

        return $found;
    }

    /**
     * The names of the methods a method calls, also through the methods of its own class it calls.
     *
     * @param  string  $source
     * @param  Class_  $class
     * @param  string  $name
     * @return list<string>
     */
    private static function reachedCallsOf(string $source, Class_ $class, string $name): array
    {
        $unmarked = [];

        foreach ($class->getMethods() as $method) {
            $start = self::startOf($method);

            $unmarked[$method->name->toString()] = substr($source, $start, $method->getEndFilePos() + 1 - $start);
        }

        $calls = [];
        $pending = [$name];

        while ($pending !== []) {
            $next = array_pop($pending);

            preg_match_all('/(?:->|::)(\w+)\(/', $unmarked[$next] ?? '', $found);

            foreach ($found[1] as $call) {
                if (! isset($calls[$call]) && isset($unmarked[$call])) {
                    $pending[] = $call;
                }

                $calls[$call] = true;
            }
        }

        return array_keys($calls);
    }

    /**
     * Why a method stands in another section than the one its kind names, or none when it stands in its own.
     *
     * @param  string  $source
     * @param  Class_  $class
     * @param  array<int, string>  $marked
     * @param  ClassMethod  $method
     * @param  string  $section
     * @return string|null
     */
    private static function typeFaultOf(
        string $source,
        Class_ $class,
        array $marked,
        ClassMethod $method,
        string $section,
    ): string|null {
        $start = self::startOf($method);
        $body = substr($source, $start, $method->getEndFilePos() + 1 - $start);
        $placed = self::placedSection($marked, $method, $body, self::writersOf($source, $class));

        $isTypeSection = in_array($placed, self::TYPE_SECTIONS, true);

        if ($placed === $section || ! $isTypeSection) {
            return null;
        }

        return "method {$method->name} belongs in {$placed}, not in {$section}";
    }

    /**
     * The faults of a model's sections as "line<TAB>fault".
     *
     * @param  string  $source
     * @param  Class_  $class
     * @return list<string>
     */
    public static function faultsOf(string $source, Class_ $class): array
    {
        $marked = self::markedSections($source);

        $validation = function (ClassMethod $method, string|null $section = null) use ($source, $class, $marked): string|null {
            $name = $method->name->toString();

            if (self::isPreamble($method)) {
                if ($section === null) {
                    return null;
                }

                return "method {$name} sits in {$section}; it belongs above the sections, before the Constructors divider";
            }

            if ($section === null) {
                return "method {$name} is outside a section";
            }

            $batchFault = self::batchFaultOf($method, $section);

            if ($batchFault !== null) {
                return $batchFault;
            }

            $isAssert = str_starts_with($name, 'assert');

            if ($isAssert && $section !== 'Asserts') {
                return "assert method {$name} sits in {$section}, not in Asserts";
            }

            if (! $isAssert && $section === 'Asserts') {
                return "method {$name} is no assert method, so it does not belong in Asserts";
            }

            $lookFault = self::lookFaultOf($method, $section);

            if ($lookFault !== null) {
                return $lookFault;
            }

            if (self::isAccessor($method) === ($section === 'Accessors')) {
                return self::typeFaultOf($source, $class, $marked, $method, $section);
            }

            if (self::isAccessor($method)) {
                return "accessor {$name} sits in {$section}, not in Accessors";
            }

            return "method {$name} is no accessor, so it does not belong in Accessors";
        };

        return [
            ...(self::needsNoSections($source, $class) ? [] : SectionFaultFinder::of(
                $source,
                $class,
                self::SECTIONS,
                $validation,
            )),
            ...self::assertFaultsOf($class),
        ];
    }

    /**
     * Whether the model has no dividers and needs none, as all its methods belong in one section.
     */
    private static function needsNoSections(string $source, Class_ $class): bool
    {
        $sections = [];

        foreach ($class->getMethods() as $method) {
            if (! self::isPreamble($method)) {
                $start = self::startOf($method);
                $body = substr($source, $start, $method->getEndFilePos() + 1 - $start);

                $sections[self::placedSection([], $method, $body, [])] = true;
            }
        }

        return self::markedSections($source) === [] && count($sections) < 2;
    }

    /**
     * The sections the source's markers open, by the offset where each marker line starts.
     *
     * @param  string  $source
     * @return array<int, string>
     */
    public static function markedSections(string $source): array
    {
        $marked = [];

        if (preg_match_all(self::MARKER_ANYWHERE, $source, $matches, PREG_OFFSET_CAPTURE) === 0) {
            return $marked;
        }

        foreach ($matches[1] as $at => $match) {
            $marked[$matches[0][$at][1]] = $match[0];
        }

        return $marked;
    }

    /**
     * The section a method already sits in, by the last marker above it, as long as that section is a known one kept by
     * place; none under a section placed by looks, an unknown one or no marker, so the method is placed by its looks.
     *
     * @param  array<int, string>  $marked
     * @param  ClassMethod  $method
     * @return string|null
     */
    private static function currentSectionOf(array $marked, ClassMethod $method): string|null
    {
        $current = null;

        foreach ($marked as $offset => $name) {
            if ($offset >= self::startOf($method)) {
                continue;
            }

            $current = null;

            if (in_array($name, self::SECTIONS, true) && ! in_array($name, self::BY_VALIDATIONS, true)) {
                $current = $name;
            }
        }

        return $current;
    }

    /**
     * The section the fixer puts a method in: an accessor in Accessors and an assert method in Asserts always, a static
     * method where its kind puts it, any other method in the section it already sits in, or where its looks put it. A
     * mutation that saves through another method of the model stays a mutation.
     *
     * @param  array<int, string>  $marked
     * @param  ClassMethod  $method
     * @param  string  $body
     * @param  array<string, true>  $writers  the methods of the model that save, also through another
     * @return string
     */
    private static function placedSection(array $marked, ClassMethod $method, string $body, array $writers): string
    {
        if (self::isAccessor($method)) {
            return 'Accessors';
        }

        if (str_starts_with($method->name->toString(), 'assert')) {
            return 'Asserts';
        }

        $current = self::currentSectionOf($marked, $method);

        if ($method->isStatic()) {
            return self::sectionOf($method, $body);
        }

        if ($current === 'Mutations' && isset($writers[$method->name->toString()])) {
            return $current;
        }

        $expected = self::sectionOf($method, $body);

        if ($current === null || in_array($expected, self::TYPE_SECTIONS, true)) {
            return $expected;
        }

        return $current;
    }

    /**
     * Where the methods' text ends: after the last method, or after the dividers left below it with nothing under them,
     * so the sorted text leaves no empty divider behind.
     */
    private static function endOfMethods(string $source, Class_ $class, ClassMethod $last): int
    {
        $end = $last->getEndFilePos() + 1;
        $closing = strrpos(substr($source, 0, $class->getEndFilePos() + 1), "\n");
        $tail = substr($source, $end, (int) $closing - $end);
        $isOnlyDividers = trim(preg_replace('#//[^\n]*#', '', $tail) ?? '') === '';

        if ($isOnlyDividers && $closing !== false) {
            return $closing;
        }

        return $end;
    }

    /**
     * The model's source with its methods sorted into sections: a method stays in the section it already sits in, an
     * accessor goes to Accessors, and a method with no section yet goes where its looks put it.
     */
    public static function sorted(string $source, Class_ $class): string
    {
        $methods = $class->getMethods();

        if ($methods === []) {
            return $source;
        }

        foreach ($class->stmts as $member) {
            $isMember = ! $member instanceof ClassMethod && ! $member instanceof Nop;

            if ($isMember && $member->getStartLine() > $methods[0]->getStartLine()) {
                throw new RuntimeException(
                    "A member below the first method stays put; move it up: line {$member->getStartLine()}",
                );
            }
        }

        $sections = array_fill_keys(self::SECTIONS, []);
        $preamble = [];
        $marked = self::markedSections($source);
        $writers = self::writersOf($source, $class);

        foreach ($methods as $method) {
            if (self::isPreamble($method)) {
                $preamble[] = self::textOf($source, $method);

                continue;
            }

            $body = substr($source, self::startOf($method), $method->getEndFilePos() + 1 - self::startOf($method));

            $sections[self::placedSection($marked, $method, $body, $writers)][] = self::textOf($source, $method);
        }

        $pieces = $preamble;

        $used = array_filter($sections);

        foreach ($used as $name => $texts) {
            $divider = count($used) > 1 ? "    // ----------[ {$name} ]----------\n\n" : '';

            $pieces[] = $divider.implode("\n\n", $texts);
        }

        $first = self::startOf($methods[0]);
        $start = strrpos(substr($source, 0, $first), "\n") + 1;
        $end = self::endOfMethods($source, $class, end($methods));

        return substr($source, 0, $start).implode("\n\n", $pieces).substr($source, $end);
    }
}
