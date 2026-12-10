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
use PhpParser\Node\UnionType;
use PhpParser\NodeFinder;
use PhpParser\PrettyPrinter\Standard;
use RuntimeException;

/**
 * What the model section rules share: where each model method belongs, the faults of the sections of a model and
 * the sort that puts its methods in their sections.
 */
final class ModelSections
{
    /** The sections a method is placed in by what it is, never kept in because it sits there. */
    public const array BY_LOOKS = [
        'Predicates',
        'Getters',
        'Accessors',
        'Asserts',
    ];

    public const array SECTIONS = [
        'Constructors',
        'Mutations',
        'Predicates',
        'Getters',
        'Accessors',
        'Relations',
        'Asserts',
        'Internals',
        'Queries',
        'Scopes',
    ];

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

    public const string ROW_WRITES = '/->(save|update|delete|forceDelete|increment|decrement|forceFill|fill|touch|push|restore)\(/';

    /** The words a static of Queries starts with: what it hands back, the model, a value, a count or a yes or no. */
    public const string QUERY_NAME = '/^(find|resolve|count|is|has|can)[A-Z]/';

    /** The reads that end a query; a constructor or a mutation leaves them to a find or resolve method of Queries. */
    public const array QUERY_ENDS = [
        'avg',
        'count',
        'exists',
        'first',
        'get',
        'max',
        'min',
        'pluck',
        'sole',
        'sum',
        'value',
    ];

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
            $method->isStatic() && preg_match(ModelClasses::ROW_MAKES, $body) === 1 => 'Constructors',
            $method->isStatic() => 'Queries',
            in_array($returns, ['void', 'never'], true) || preg_match(self::ROW_WRITES, $body) === 1 => 'Mutations',
            self::returnsBool($method) => 'Predicates',
            default => 'Getters',
        };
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
        $lines = array_filter(explode("\n", $text), fn (string $line) => preg_match(SectionFaults::MARKER, $line) !== 1);

        return trim(implode("\n", $lines), "\n");
    }

    /**
     * The model's constructors: its public static methods under the Constructors marker.
     *
     * @return list<ClassMethod>
     */
    private static function constructorsOf(string $source, Class_ $class): array
    {
        $marked = self::markedSections($source);

        return array_values(array_filter(
            $class->getMethods(),
            fn (ClassMethod $method) => $method->isPublic() && $method->isStatic()
                && self::currentSectionOf($marked, $method) === 'Constructors',
        ));
    }

    /**
     * The model's row builders that only one constructor of the model calls, once, as [line, builder, constructor]: such
     * a builder is inlined into that constructor, unless something outside the model calls it.
     *
     * @return list<array{0: int, 1: string, 2: string}>
     */
    public static function builderCandidates(string $source, Class_ $class): array
    {
        $constructors = array_map(fn (ClassMethod $method) => $method->name->toString(), self::constructorsOf($source, $class));
        $callers = [];

        foreach ($class->getMethods() as $caller) {
            $calls = new NodeFinder()->find($caller->stmts ?? [], fn (Node $node) => $node instanceof StaticCall
                && $node->class instanceof Name && in_array($node->class->toLowerString(), ['self', 'static'], true)
                && $node->name instanceof Identifier);

            foreach ($calls as $call) {
                $callers[$call->name->toString()][] = $caller->name->toString();
            }
        }

        $candidates = [];

        foreach ($class->getMethods() as $method) {
            $name = $method->name->toString();
            $selfCallers = $callers[$name] ?? [];

            $body = substr($source, $method->getStartFilePos(), $method->getEndFilePos() + 1 - $method->getStartFilePos());

            $isBuilder = $method->isStatic() && preg_match(ModelClasses::ROW_MAKES, $body) === 1;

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
     * Whether a statement calls one of the model's own asserts: $this->assertX(...), self::assertX(...) or
     * static::assertX(...).
     */
    private static function isModelAssertion(Node\Stmt $statement): bool
    {
        $call = $statement instanceof Node\Stmt\Expression ? $statement->expr : null;
        $isSelf = $call instanceof MethodCall && $call->var instanceof Node\Expr\Variable && $call->var->name === 'this'
            || $call instanceof StaticCall && $call->class instanceof Name && in_array($call->class->toLowerString(), [
                'self',
                'static',
            ], true);

        return $isSelf && $call->name instanceof Identifier && str_starts_with($call->name->toString(), 'assert');
    }

    /**
     * The read a statement binds, as the name of its variable, when it reads one row that may be missing: ->first() or
     * ->find(...); null for any other statement.
     */
    private static function readRowOf(Node\Stmt $statement): string|null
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
        $handed = self::isModelAssertion($statement) && array_any(
            $statement->expr->getArgs(),
            fn (Node\Arg $argument) => $argument->value instanceof Node\Expr\Variable && $argument->value->name === $variable,
        );
        $throws = $statement instanceof Node\Stmt\If_
            && array_any($statement->stmts, fn (Node $node) => $node instanceof Node\Stmt\Expression && $node->expr instanceof Node\Expr\Throw_);
        $compared = $throws && new NodeFinder()->findFirst([$statement->cond], fn (Node $node) => $node instanceof Node\Expr\BinaryOp\Identical
            && ($node->left instanceof Node\Expr\Variable && $node->left->name === $variable || $node->right instanceof Node\Expr\Variable && $node->right->name === $variable)
            && ($node->left instanceof Node\Expr\ConstFetch || $node->right instanceof Node\Expr\ConstFetch)) !== null;

        return $handed || $compared;
    }

    /**
     * The faults of the model's asserts as "line<TAB>fault": an assert guards a
     * precondition, so it never takes a nullable model; a method calls its own asserts before its work; and a row read
     * that is judged for absence right after it is a firstOr or findOr that fails with the exception's throwing().
     *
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

                if ($isNullable && $takesModel && $parameter->var instanceof Node\Expr\Variable) {
                    $faults[] = "{$method->getStartLine()}\tassert {$name} takes the nullable \${$parameter->var->name}: an assert guards a"
                        .' precondition, so read the row with firstOr or findOr instead';
                }
            }

            $statements = array_values($method->stmts ?? []);
            $hasWorked = false;

            foreach ($statements as $at => $statement) {
                $record = self::readRowOf($statement);
                $next = $statements[$at + 1] ?? null;

                if ($record !== null && $next !== null && self::judgesAbsence($next, $record)) {
                    $faults[] = "{$statement->getStartLine()}\tmethod {$name} reads \${$record} and then judges it for absence: read it"
                        .' with firstOr or findOr and the exception\'s throwing()';
                }

                // An assert of what a call returned checks that call, not a precondition.
                $validatesACall = self::isModelAssertion($statement) && array_any(
                    $statement->expr->getArgs(),
                    fn (Node\Arg $argument) => $argument->value instanceof Node\Expr\CallLike,
                );

                if (self::isModelAssertion($statement) && ! $validatesACall && $hasWorked) {
                    $faults[] = "{$statement->getStartLine()}\tmethod {$name} calls an assert after its work: call each assert first";
                }

                $isBinding = $statement instanceof Node\Stmt\Expression && $statement->expr instanceof Node\Expr\Assign
                    && $statement->expr->var instanceof Node\Expr\Variable && $statement->expr->var->name !== 'this';
                // A leave-early guard (if (...) { return ...; }) decides that nothing is to be done, which is no work.
                $isGuard = $statement instanceof Node\Stmt\If_ && $statement->else === null && $statement->elseifs === []
                    && array_all($statement->stmts, fn (Node $node) => $node instanceof Node\Stmt\Return_);
                $hasWorked = $hasWorked || ! self::isModelAssertion($statement) && ! $isBinding && ! $isGuard || $validatesACall;
            }
        }

        return $faults;
    }

    /**
     * One for a model that extends another model, such as Chat over Inbox, whose create it inherits; none for a model that
     * extends the journal's base model.
     */
    private static function inheritedConstructorCount(Class_ $class): int
    {
        $parent = $class->extends?->getLast() ?? 'JournalModel';

        if (in_array($parent, ['JournalModel', 'Model', 'Pivot'], true)) {
            return 0;
        }

        return 1;
    }

    /**
     * A constructor is named create, or createFor and what it is made from beside the create that makes the row when the
     * model has several; one that writes a batch through insertRecords is createMany or createManyFor and returns the ids it
     * wrote. None for any other method.
     */
    private static function constructorNameFault(ClassMethod $method, string|null $section, int $constructorCount): string|null
    {
        $name = $method->name->toString();

        if ($section !== 'Constructors' || ! $method->isPublic() || ! $method->isStatic()) {
            return null;
        }

        $isBatch = new NodeFinder()->findFirst($method->stmts ?? [], fn (Node $node) => $node instanceof StaticCall
            && $node->name instanceof Identifier && $node->name->toString() === 'insertRecords') !== null;
        $prefix = 'create';

        if ($isBatch) {
            $prefix = 'createMany';
        }

        if ($isBatch && ! ($method->returnType instanceof Identifier && $method->returnType->toString() === 'array')) {
            return "batch constructor {$name} returns the ids of the rows it wrote, as an array";
        }

        if ($constructorCount === 1 && $name !== $prefix) {
            return "constructor {$name} is the model's only one, so it is named {$prefix}";
        }

        if ($constructorCount > 1 && $name !== $prefix && preg_match('/^'.$prefix.'For[A-Z]/', $name) !== 1) {
            return "constructor {$name} is one of {$constructorCount}, so it is named {$prefix}For and what it is made from";
        }

        return null;
    }

    /**
     * Why a method does not belong in the section it sits in: a predicate answers yes or no, a getter gives a value.
     */
    private static function lookFaultOf(ClassMethod $method, string $section): string|null
    {
        $name = $method->name->toString();
        $isRecordReply = $method->isPublic() && ! $method->isStatic();

        if (self::isAccessor($method)) {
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
     * Why a static of Queries is named or built wrong: it starts with find when it hands back the model, none or a list of
     * it, resolve when it hands back a value, count for a count and is, has or can for a yes or no, and it never makes or
     * writes a row. A method that implements a contract, marked #[Override], keeps the contract's name.
     */
    private static function queryFaultOf(ClassMethod $method, string|null $section, string $model, string $body): string|null
    {
        $name = $method->name->toString();

        if ($section !== 'Queries' || ! $method->isPublic() || ! $method->isStatic() || self::isOverride($method)) {
            return null;
        }

        if (preg_match(ModelClasses::ROW_MAKES, $body) === 1 || preg_match(self::ROW_WRITES, $body) === 1) {
            return "query {$name} makes or writes a row: it is a constructor named create, in Constructors";
        }

        if (preg_match(self::QUERY_NAME, $name, $word) !== 1) {
            return "query {$name} starts with find, resolve, count, is, has or can, by what it hands back";
        }

        $modelType = '/(?<![\\w\\\\])(self|static|'.$model.')(?![\\w\\\\])/';
        $givesModel = preg_match($modelType, self::returnedTypeText($method)) === 1;

        return match (true) {
            $word[1] === 'find' && ! $givesModel => "query {$name} hands back no {$model}: name it resolve",
            $word[1] === 'resolve' && $givesModel => "query {$name} hands back the {$model}: name it find",
            $word[1] === 'count' && self::returnedName($method) !== 'int' => "query {$name} counts nothing: it returns an int",
            in_array($word[1], [
                'is',
                'has',
                'can',
            ], true) && ! self::returnsBool($method) => "query {$name} answers no yes or no",
            default => null,
        };
    }

    /**
     * The return type a method states, its @return line before its declared type.
     */
    private static function returnedTypeText(ClassMethod $method): string
    {
        if (preg_match('/@return\s+(.+)$/m', $method->getDocComment()?->getText() ?? '', $documented) === 1) {
            return $documented[1];
        }

        if ($method->returnType === null) {
            return '';
        }

        return new Standard()->prettyPrint([$method->returnType]);
    }

    private static function isOverride(ClassMethod $method): bool
    {
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (ltrim($attribute->name->toString(), '\\') === 'Override') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Why a constructor or a mutation reads for itself: it ends a query with a read such as max or first, which a find or
     * resolve method of Queries does in one named place.
     */
    private static function endedQueryFaultOf(ClassMethod $method, string|null $section = null): string|null
    {
        if (! in_array($section, ['Constructors', 'Mutations'], true)) {
            return null;
        }

        $ending = new NodeFinder()->findFirst($method->stmts ?? [], function (Node $node): bool {
            if (! $node instanceof MethodCall || ! $node->name instanceof Identifier) {
                return false;
            }

            if (! in_array($node->name->toString(), self::QUERY_ENDS, true)) {
                return false;
            }

            $root = $node->var;

            while ($root instanceof MethodCall) {
                $root = $root->var;
            }

            return $root instanceof StaticCall && $root->name instanceof Identifier && $root->name->toString() === 'query';
        });

        if (! $ending instanceof MethodCall) {
            return null;
        }

        return "method {$method->name->toString()} ends a query with {$ending->name->toString()}(): read it through a find"
            .' or resolve method of Queries';
    }

    /**
     * The faults of a model's sections as "line<TAB>fault".
     *
     * @return list<string>
     */
    public static function faultsOf(string $source, Class_ $class): array
    {
        $constructorCount = count(self::constructorsOf($source, $class)) + self::inheritedConstructorCount($class);
        $model = $class->name?->toString() ?? '';

        $validation = function (ClassMethod $method, string|null $section = null) use ($constructorCount, $model, $source): string|null {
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

            $constructorFault = self::constructorNameFault($method, $section, $constructorCount);

            if ($constructorFault !== null) {
                return $constructorFault;
            }

            $queryFault = self::queryFaultOf($method, $section, $model, self::textOf($source, $method))
                ?? self::endedQueryFaultOf($method, $section);

            if ($queryFault !== null) {
                return $queryFault;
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
                return null;
            }

            if (self::isAccessor($method)) {
                return "accessor {$name} sits in {$section}, not in Accessors";
            }

            return "method {$name} is no accessor, so it does not belong in Accessors";
        };

        return [
            ...SectionFaults::of($source, $class, self::SECTIONS, $validation),
            ...self::assertFaultsOf($class),
        ];
    }

    /**
     * The sections the source's markers open, by the offset where each marker line starts.
     *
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
     */
    private static function currentSectionOf(array $marked, ClassMethod $method): string|null
    {
        $current = null;

        foreach ($marked as $offset => $name) {
            if ($offset >= self::startOf($method)) {
                continue;
            }

            $current = null;

            if (in_array($name, self::SECTIONS, true) && ! in_array($name, self::BY_LOOKS, true)) {
                $current = $name;
            }
        }

        return $current;
    }

    /**
     * The section the fixer puts a method in: an accessor in Accessors and an assert method in Asserts always, a static
     * method not named create out of Constructors into Queries, a method of the row out of Queries to where its looks
     * put it, any other method in the section it already sits in, or where its looks put it.
     *
     * @param  array<int, string>  $marked
     */
    private static function placedSection(array $marked, ClassMethod $method, string $body): string
    {
        if (self::isAccessor($method)) {
            return 'Accessors';
        }

        if (str_starts_with($method->name->toString(), 'assert')) {
            return 'Asserts';
        }

        $current = self::currentSectionOf($marked, $method);

        $isCreate = str_starts_with($method->name->toString(), 'create');

        if ($current === 'Constructors' && $method->isStatic() && ! $isCreate) {
            return 'Queries';
        }

        if ($current === 'Queries' && $method->isStatic() && $method->isPublic() && $isCreate) {
            return 'Constructors';
        }

        if ($current === 'Queries' && ! $method->isStatic()) {
            return self::sectionOf($method, $body);
        }

        return $current ?? self::sectionOf($method, $body);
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
            if (! $member instanceof ClassMethod && $member->getStartLine() > $methods[0]->getStartLine()) {
                throw new RuntimeException(
                    "A member below the first method stays put; move it up: line {$member->getStartLine()}",
                );
            }
        }

        $sections = array_fill_keys(self::SECTIONS, []);
        $preamble = [];
        $marked = self::markedSections($source);

        foreach ($methods as $method) {
            if (self::isPreamble($method)) {
                $preamble[] = self::textOf($source, $method);

                continue;
            }

            $body = substr($source, self::startOf($method), $method->getEndFilePos() + 1 - self::startOf($method));
            $sections[self::placedSection($marked, $method, $body)][] = self::textOf($source, $method);
        }

        $pieces = $preamble;

        foreach (array_filter($sections) as $name => $texts) {
            $pieces[] = "    // ----------[ {$name} ]----------\n\n".implode("\n\n", $texts);
        }

        $first = self::startOf($methods[0]);
        $start = strrpos(substr($source, 0, $first), "\n") + 1;
        $end = end($methods)->getEndFilePos() + 1;

        return substr($source, 0, $start).implode("\n\n", $pieces).substr($source, $end);
    }
}
