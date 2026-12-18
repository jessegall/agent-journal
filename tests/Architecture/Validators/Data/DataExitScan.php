<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use Override;
use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\Trait_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Support\HttpRequestCallScan;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * For each class a file declares: whether it is a Spatie Data class, whether it goes to the frontend, the classes its
 * values hold, and the classes the file sends out of the server: to a client, storage, a queue or JSON. A value that
 * only comes in, from a request or an API answer, does not count.
 *
 * @extends CodeValidator<array{type: string, base: string|null, isTyped: bool, holds: list<string>, parent: string|null, returns: array<string, list<string>>, sends: list<string>, stores: list<string>}>
 */
final readonly class DataExitScan extends CodeValidator
{
    /**
     * The controller method that renders a page object as the answer.
     */
    private const string RENDER_METHOD = 'renderPage';

    /**
     * The Spatie base classes a value class extends, by full name.
     */
    private const array SPATIE_BASES = [
        'Spatie\\LaravelData\\Data' => 'Data',
        'Spatie\\LaravelData\\Resource' => 'Resource',
        'Spatie\\LaravelData\\Dto' => 'Dto',
        'App\\Engine\\Data\\JournalData' => 'Data',
        'App\\Engine\\Data\\JournalResource' => 'Resource',
        'App\\Engine\\Data\\JournalDto' => 'Dto',
    ];

    /**
     * The folders whose classes hand values out of the server: what a public method there returns leaves.
     */
    private const string EXIT_FOLDER = '#/(Mcp|Controllers|Loaders|Http/Responses|Drivers/Hooks)/#';

    /**
     * The folders whose classes are queued, broadcast or kept: what their constructors take leaves with them.
     */
    /**
     * The methods that turn a value into output.
     */
    /**
     * The mark of a call whose answer another class's method declares, read as "@call:Class::method".
     */
    public const string CALL_MARK = '@call:';

    /**
     * The output methods.
     */
    private const array OUTPUT_METHODS = [
        'toArray',
        'toJson',
        'jsonSerialize',
        'toResponse',
        'transform',
        'all',
    ];

    /**
     * The calls that hand their arguments out as a result or a response.
     */
    private const array OUTPUT_CALLS = [
        'hasSucceeded',
        'json',
        'structured',
        'response',
    ];

    /**
     * The carrier folder.
     */
    private const string CARRIER_FOLDER = '#/(Events|Jobs|Commands)/|/States/.*State\.php$#';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'data-exits-33';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $results = [];

        // An abstract value class is a value too: what its subclasses hold crosses with it.
        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $isBase = isset(self::SPATIE_BASES[$class->namespacedName?->toString() ?? '']);

            // The journal's own bases are no values: counted as one, each would link every value class to every other.
            if ($class->namespacedName === null || $isBase) {
                continue;
            }

            $parent = $class->extends?->toString() ?? '';

            $results[] = [
                'type' => $class->namespacedName->toString(),
                'base' => self::SPATIE_BASES[$parent] ?? null,
                'isTyped' => self::hasAttribute($class->attrGroups, 'TypeScript'),
                'holds' => self::heldTypesOf($class),
                'parent' => $parent === '' || isset(self::SPATIE_BASES[$parent]) ? null : $parent,
                'returns' => self::returnTypesOf($class),
                'sends' => self::sentTypesOf($class, $file->path),
                'stores' => self::storedTypesOf($class, $file->path),
            ];
        }

        // A trait's methods run in the classes that use it, so what they send leaves the server too.
        foreach (NodeIndex::findInstanceOf($file->statements, Trait_::class) as $trait) {
            if ($trait->namespacedName === null) {
                continue;
            }

            $results[] = [
                'type' => $trait->namespacedName->toString(),
                'base' => null,
                'isTyped' => false,
                'holds' => [],
                'parent' => null,
                'returns' => self::returnTypesOf($trait),
                'sends' => self::sentTypesOf($trait, $file->path),
                'stores' => [],
            ];
        }

        // An interface answers calls too: its methods' return types resolve calls made through it.
        foreach (NodeIndex::findInstanceOf($file->statements, Interface_::class) as $interface) {
            if ($interface->namespacedName === null) {
                continue;
            }

            $returns = [];

            foreach ($interface->getMethods() as $method) {
                $returns[$method->name->toString()] = self::namesIn($method->returnType);
            }

            $results[] = [
                'type' => $interface->namespacedName->toString(),
                'base' => null,
                'isTyped' => false,
                'holds' => [],
                'parent' => null,
                'returns' => $returns,
                'sends' => [],
                'stores' => [],
            ];
        }

        return $results;
    }

    /**
     * The classes the class's own values hold: its properties' and constructor parameters' types, and the item class
     * a DataCollectionOf names.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function heldTypesOf(Class_ $class): array
    {
        $types = self::documentationTypesOf($class);

        foreach ($class->getProperties() as $property) {
            if (! self::hasAttribute($property->attrGroups, 'Hidden')) {
                array_push($types, ...self::namesIn($property->type), ...self::collectedIn($property->attrGroups));
            }
        }

        // A hidden parameter is a service the class is given, never a value it holds.
        $constructor = $class->getMethod('__construct');

        foreach ($constructor === null ? [] : $constructor->params as $parameter) {
            if (! self::hasAttribute($parameter->attrGroups, 'Hidden')) {
                array_push($types, ...self::namesIn($parameter->type), ...self::collectedIn($parameter->attrGroups));
            }
        }

        return array_values(array_unique($types));
    }

    /**
     * The classes the doc comments of the class's properties and constructor name, such as list<TurnRequest>, resolved
     * through the file's imports and its own namespace.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function documentationTypesOf(Class_ $class): array
    {
        $comments = array_map(fn (Property $property) => (string) $property->getDocComment()?->getText(), $class->getProperties());

        $comments[] = (string) $class->getMethod('__construct')?->getDocComment()?->getText();

        $namespace = $class->namespacedName === null ? '' : substr($class->namespacedName->toString(), 0, (int) strrpos($class->namespacedName->toString(), '\\'));
        $imports = self::importsAbove($class);
        $types = [];

        foreach ($comments as $comment) {
            self::regexMatchAll('/(?:<|,\s*|\|)([A-Z][A-Za-z0-9_]*)(?=[>,|\[\s])|([A-Z][A-Za-z0-9_]*)\[\]/', $comment, $found);

            foreach (array_filter([...$found[1], ...$found[2]]) as $short) {
                $types[] = $imports[$short] ?? "{$namespace}\\{$short}";
            }
        }

        return $types;
    }

    /**
     * The classes a command's @extends Command<...>, or a base command's such as TaskCommand<...>, names as its
     * receipt, resolved through the file's imports and its own namespace.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function receiptTypesOf(Class_ $class): array
    {
        $comment = (string) $class->getDocComment()?->getText();

        if (self::regexMatch('/@extends\s+\w*Command<(.+)>\s*$/m', $comment, $receipt) !== 1) {
            return [];
        }

        $namespace = $class->namespacedName === null ? '' : substr($class->namespacedName->toString(), 0, (int) strrpos($class->namespacedName->toString(), '\\'));
        $imports = self::importsAbove($class);

        self::regexMatchAll('/[A-Z][A-Za-z0-9_]*/', $receipt[1], $found);

        return array_values(array_map(fn (string $short) => $imports[$short] ?? "{$namespace}\\{$short}", $found[0]));
    }

    /**
     * The file's imports above the class, by the short name each one gives.
     *
     * @param  ClassLike  $class
     * @return array<string, string>
     */
    private static function importsAbove(ClassLike $class): array
    {
        $node = $class->getAttribute('parent');
        $statements = $node instanceof Node\Stmt\Namespace_ ? $node->stmts : [];
        $imports = [];

        foreach ($statements as $statement) {
            if ($statement instanceof Node\Stmt\Use_) {
                foreach ($statement->uses as $use) {
                    $imports[$use->getAlias()->toString()] = $use->name->toString();
                }
            }
        }

        return $imports;
    }

    /**
     * The classes the class sends out of the process: a model's casts, a handler's answer, what an event or job carries,
     * what an exit folder's methods return or build, what a routine keeps, and what is encoded as JSON.
     *
     * @param  Class_  $class
     * @param  string  $path
     * @return list<string>
     */
    private static function storedTypesOf(Class_ $class, string $path): array
    {
        $types = [];
        $casts = $class->getMethod('casts');

        if ($casts !== null) {
            foreach (NodeIndex::findInstanceOf([$casts], ClassConstFetch::class) as $fetch) {
                array_push($types, ...self::namesIn($fetch->class));
            }
        }

        // A custom Eloquent cast keeps in a column what it builds and turns into output.
        if (array_any($class->implements, fn (Name $name) => $name->getLast() === 'CastsAttributes')) {
            array_push($types, ...self::builtIn($class), ...self::namesIn($class->getMethod('get')?->returnType));
        }

        $handle = $class->getMethod('handle');

        if ($handle !== null && str_ends_with($path, 'Handler.php')) {
            array_push($types, ...self::namesIn($handle->returnType));

            // A handler that yields its children returns its receipt from the generator, such as return new Receipt().
            foreach (NodeIndex::findInstanceOf([$handle], Node\Stmt\Return_::class) as $returned) {
                $made = $returned->expr === null ? null : self::madeClassOf($returned->expr);

                if ($made !== null) {
                    $types[] = $made;
                }
            }
        }

        // A command names its receipt in @extends Command<Receipt>, so a receipt built in a private method counts too.
        if (str_ends_with($path, 'Command.php')) {
            array_push($types, ...self::receiptTypesOf($class));
        }

        // A declaration is a file the journal reads and writes, so it and what it holds cross the edge.
        if (str_contains($path, '/Declarations/') && $class->namespacedName !== null) {
            $types[] = $class->namespacedName->toString();
        }

        if (self::regexMatch(self::CARRIER_FOLDER, $path) === 1) {
            array_push($types, ...self::heldTypesOf($class));
        }

        array_push($types, ...self::namedForBuildingIn($class));

        return array_values(array_unique($types));
    }

    /**
     * The classes the class sends out of the server without keeping them: what an exit folder's public methods
     * return, what is turned into output or handed to a result or response, and what is encoded as JSON.
     *
     * @param  ClassLike  $class
     * @param  string  $path
     * @return list<string>
     */
    private static function sentTypesOf(ClassLike $class, string $path): array
    {
        $types = [];

        // What a class in an exit folder answers leaves the server; a trait's methods answer the class that uses it.
        if ($class instanceof Class_ && self::regexMatch(self::EXIT_FOLDER, $path) === 1) {
            foreach ($class->getMethods() as $method) {
                if (! $method->isPublic()) {
                    continue;
                }

                array_push($types, ...self::namesIn($method->returnType));
            }
        }

        array_push($types, ...self::serializedIn($class), ...self::renderedPagesIn($class));

        $requests = HttpRequestCallScan::in($class);

        // A value handed to a response's constructor is sent as the answer, such as new JsonResponse($inspection).
        foreach ($class->getMethods() as $method) {
            $known = self::variableTypesIn($method, self::propertyTypesOf($class), self::returnTypesOf($class));

            foreach (NodeIndex::findInstanceOf([$method], New_::class) as $made) {
                if ($made->class instanceof Name && str_ends_with($made->class->getLast(), 'Response')) {
                    foreach ($made->getArgs() as $argument) {
                        array_push($types, ...self::typesOf($argument->value, $known, self::propertyTypesOf($class), self::returnTypesOf($class)));
                    }
                }
            }

            // A value handed to an HTTP request as its body is sent to the other side, such as post('create', $config).
            $callsOfMethod = NodeIndex::findInstanceOf([$method], MethodCall::class);

            foreach ($requests as $request) {
                $body = HttpRequestCallScan::bodyOf($request);

                if ($body !== null && in_array($request, $callsOfMethod, true)) {
                    array_push($types, ...self::typesOf($body, $known, self::propertyTypesOf($class), self::returnTypesOf($class)));
                }
            }
        }

        foreach (NodeIndex::findInstanceOf($class->stmts, FuncCall::class) as $call) {
            if ($call->name instanceof Name && $call->name->getLast() === 'json_encode') {
                array_push($types, ...self::builtIn($call));
            }
        }

        return array_values(array_unique($types));
    }

    /**
     * The classes whose values the class turns into output: toArray(), toJson() or the like called on a value of a known
     * class (a parameter, a property, or a variable made with new or a static call), or such a value handed to a tool
     * result or a JSON response.
     *
     * @param  ClassLike  $class
     * @return list<string>
     */
    private static function serializedIn(ClassLike $class): array
    {
        $properties = self::propertyTypesOf($class);
        $returns = [];
        $types = [];

        foreach ($class->getMethods() as $method) {
            $returns[$method->name->toString()] = self::namesIn($method->returnType);
        }

        foreach ($class->getMethods() as $method) {
            $known = self::variableTypesIn($method, $properties, $returns);

            foreach (NodeIndex::findInstanceOf([$method], MethodCall::class) as $call) {
                if ($call->name instanceof Node\Identifier && in_array($call->name->toString(), self::OUTPUT_METHODS, true)) {
                    // A value that turns itself into output, such as $this->toJson() in a cursor, crosses the edge.
                    $receiver = self::isSelfValue($call->var) ? [$class->namespacedName?->toString() ?? ''] : [];

                    array_push($types, ...$receiver, ...self::typesOf($call->var, $known, $properties, $returns));
                }
            }

            foreach (NodeIndex::find([$method], fn (Node $node) => ($node instanceof MethodCall || $node instanceof StaticCall)
                && $node->name instanceof Node\Identifier && in_array($node->name->toString(), self::OUTPUT_CALLS, true)) as $call) {
                if (! $call instanceof MethodCall && ! $call instanceof StaticCall) {
                    continue;
                }

                foreach ($call->getArgs() as $argument) {
                    array_push($types, ...self::typesOf($argument->value, $known, $properties, $returns));
                }
            }
        }

        return $types;
    }

    /**
     * The class each method of the class returns, by method name.
     *
     * @param  ClassLike  $class
     * @return array<string, list<string>>
     */
    private static function returnTypesOf(ClassLike $class): array
    {
        $returns = [];

        foreach ($class->getMethods() as $method) {
            $documented = self::documentedReturnsOf($method, $class);

            $returns[$method->name->toString()] = [
                ...self::namesIn($method->returnType),
                ...$documented,
            ];
        }

        return $returns;
    }

    /**
     * The classes a method's @return line names inside a generic, such as list<CandidatesDefinitionData>, resolved
     * through the file's imports and its own namespace: a value that leaves inside an array is named only there.
     *
     * @param  ClassMethod  $method
     * @param  ClassLike  $class
     * @return list<string>
     */
    private static function documentedReturnsOf(ClassMethod $method, ClassLike $class): array
    {
        $comment = (string) $method->getDocComment()?->getText();

        if (self::regexMatch('/@return\s+(\S+)/', $comment, $returnLine) !== 1) {
            return [];
        }

        $className = (string) $class->namespacedName?->toString();
        $namespace = substr($className, 0, (int) strrpos($className, '\\'));
        $imports = self::importsAbove($class);

        self::regexMatchAll('/<([A-Z][A-Za-z0-9_]*)>/', $returnLine[1], $found);

        return array_values(array_map(fn (string $short) => $imports[$short] ?? "{$namespace}\\{$short}", $found[1]));
    }

    /**
     * The page classes a controller renders with $this->renderPage(XPage::class, ...): the page is sent as the answer,
     * never kept.
     *
     * @param  ClassLike  $class
     * @return list<string>
     */
    private static function renderedPagesIn(ClassLike $class): array
    {
        $calls = NodeIndex::findInstanceOf($class->stmts, MethodCall::class);
        $renders = array_filter($calls, self::isPageRender(...));
        $pages = array_map(self::namedClassOf(...), $renders);

        return array_values(array_filter($pages));
    }

    /**
     * A pipeline run names the type its pipeline gives back, which the caller only uses and never keeps.
     */
    private static function isPipelineRun(MethodCall $call): bool
    {
        $runner = $call->var;

        $isOnRunner = $runner instanceof Node\Expr\PropertyFetch && $runner->name instanceof Node\Identifier
            && $runner->name->toString() === 'pipelines';

        return $isOnRunner && $call->name instanceof Node\Identifier && in_array($call->name->toString(), [
            'run',
            'runSteps',
        ], true);
    }

    /**
     * A scope's restrictBySource() names the one type its source must give; it builds and keeps nothing.
     */
    private static function isScopeRestriction(MethodCall $call): bool
    {
        return $call->name instanceof Node\Identifier && $call->name->toString() === 'restrictBySource';
    }

    /**
     * Whether the class is a page object by its name, which PageLayoutNamesTest holds: a page, or a layout pages extend.
     */
    private static function isPageName(string $class): bool
    {
        return str_ends_with($class, 'Page') || str_ends_with($class, 'Layout');
    }

    /**
     * @param  MethodCall  $call
     * @return bool
     */
    private static function isPageRender(MethodCall $call): bool
    {
        $isNamed = $call->name instanceof Node\Identifier && $call->name->toString() === self::RENDER_METHOD;

        return $isNamed && self::isRootedAtCurrent($call->var) && ! $call->isPartialFunctionApplication();
    }

    /**
     * The class the call's first argument names with ::class, if it names one.
     */
    private static function namedClassOf(MethodCall $call): string|null
    {
        $value = $call->getArgs()[0]->value ?? null;

        if (! $value instanceof ClassConstFetch || ! $value->class instanceof Name) {
            return null;
        }

        return $value->class->toString();
    }

    /**
     * The value classes named with ::class as an argument of the class's own method, such as a receipt class a service
     * builds and keeps. A page handed to renderPage is sent instead, and a page or layout named anywhere else is only
     * asked about, such as its child pages.
     *
     * @param  ClassLike  $class
     * @return list<string>
     */
    private static function namedForBuildingIn(ClassLike $class): array
    {
        $types = [];

        foreach (NodeIndex::findInstanceOf($class->stmts, MethodCall::class) as $call) {
            if (! self::isRootedAtCurrent($call->var) || $call->isPartialFunctionApplication() || self::isPageRender($call)
                || self::isPipelineRun($call) || self::isScopeRestriction($call)) {
                continue;
            }

            foreach ($call->getArgs() as $argument) {
                $value = $argument->value;

                if ($value instanceof ClassConstFetch && $value->class instanceof Name
                    && $value->name instanceof Node\Identifier && $value->name->toString() === 'class'
                    && ! self::isPageName($value->class->toString())) {
                    $types[] = $value->class->toString();
                }
            }
        }

        return $types;
    }

    /**
     * The class of each property the class declares, by property name.
     *
     * @param  ClassLike  $class
     * @return array<string, list<string>>
     */
    private static function propertyTypesOf(ClassLike $class): array
    {
        $types = [];

        foreach ($class->getProperties() as $property) {
            foreach ($property->props as $item) {
                $types[$item->name->toString()] = self::namesIn($property->type);
            }
        }

        $constructor = $class->getMethod('__construct');

        foreach ($constructor === null ? [] : $constructor->params as $parameter) {
            if ($parameter->flags !== 0 && $parameter->var instanceof Node\Expr\Variable && is_string($parameter->var->name)) {
                $types[$parameter->var->name] = self::namesIn($parameter->type);
            }
        }

        return $types;
    }

    /**
     * The class of each variable the method types: its parameters, and variables made with new, a static call or a
     * call on a value of a known class.
     *
     * @param  ClassMethod  $method
     * @param  array<string, list<string>>  $properties
     * @param  array<string, list<string>>  $returns
     * @return array<string, list<string>>
     */
    private static function variableTypesIn(ClassMethod $method, array $properties, array $returns): array
    {
        $types = [];

        foreach ($method->params as $parameter) {
            if ($parameter->var instanceof Node\Expr\Variable && is_string($parameter->var->name)) {
                $types[$parameter->var->name] = self::namesIn($parameter->type);
            }
        }

        foreach (NodeIndex::findInstanceOf([$method], Node\Expr\Assign::class) as $assign) {
            if ($assign->var instanceof Node\Expr\Variable && is_string($assign->var->name)) {
                $made = self::madeClassOf($assign->expr);
                $called = $assign->expr instanceof MethodCall ? self::typesOf($assign->expr, $types, $properties, $returns) : [];

                $types[$assign->var->name] = $made === null ? ($called ?: ($types[$assign->var->name] ?? [])) : [$made];
            }
        }

        return $types;
    }

    /**
     * The classes an expression's value is known to be.
     *
     * @param  Node\Expr  $value
     * @param  array<string, list<string>>  $variables
     * @param  array<string, list<string>>  $properties
     * @param  array<string, list<string>>  $returns  the class's own methods' return types
     * @return list<string>
     */
    private static function typesOf(Node\Expr $value, array $variables, array $properties, array $returns): array
    {
        $made = self::madeClassOf($value);

        return match (true) {
            $made !== null => [$made],
            $value instanceof Node\Expr\Variable && is_string($value->name) => $variables[$value->name] ?? [],
            $value instanceof Node\Expr\PropertyFetch && $value->name instanceof Node\Identifier => $properties[$value->name->toString()] ?? [],
            $value instanceof MethodCall && self::isCurrent($value->var) && $value->name instanceof Node\Identifier => $returns[$value->name->toString()] ?? [],
            $value instanceof MethodCall && $value->name instanceof Node\Identifier => array_map(
                fn (string $receiver) => self::CALL_MARK.$receiver.'::'.$value->name->toString(),
                self::typesOf($value->var, $variables, $properties, $returns),
            ),
            // What a function such as array_map(Item::of(...), $rows) gives back is made from its arguments.
            $value instanceof FuncCall && ! $value->isPartialFunctionApplication() => array_merge(...array_map(
                fn (Node\Arg $argument) => self::typesOf($argument->value, $variables, $properties, $returns),
                $value->getArgs(),
            )),
            default => [],
        };
    }

    /**
     * @param  Node\Expr  $value
     * @return bool
     */
    private static function isRootedAtCurrent(Node\Expr $value): bool
    {
        while ($value instanceof Node\Expr\PropertyFetch) {
            $value = $value->var;
        }

        return self::isCurrent($value);
    }

    /**
     * @param  Node\Expr  $value
     * @return bool
     */
    private static function isCurrent(Node\Expr $value): bool
    {
        return $value instanceof Node\Expr\Variable && $value->name === 'this';
    }

    /**
     * Whether the value is the class's own: $this, or what a self:: or static:: factory makes, such as
     * self::fromExecution($execution)->toArray().
     */
    private static function isSelfValue(Node\Expr $value): bool
    {
        $isSelfFactory = $value instanceof StaticCall && $value->class instanceof Name
            && in_array(strtolower($value->class->toString()), ['self', 'static'], true);

        return self::isCurrent($value) || $isSelfFactory;
    }

    /**
     * The class a new or a static call on a named class makes, such as new Receipt() or Receipt::from([...]).
     */
    private static function madeClassOf(Node\Expr $value): string|null
    {
        $isMade = ($value instanceof New_ || $value instanceof StaticCall) && $value->class instanceof Name
            && ! in_array(strtolower($value->class->toString()), ['self', 'static', 'parent'], true);

        if ($isMade) {
            return $value->class->toString();
        }

        return null;
    }

    /**
     * The classes made inside the node with new or a static from() or of().
     *
     * @param  Node  $node
     * @return list<string>
     */
    private static function builtIn(Node $node): array
    {
        $types = [];

        foreach (NodeIndex::find([$node], fn (Node $found) => $found instanceof New_ || $found instanceof StaticCall) as $made) {
            if (($made instanceof New_ || $made instanceof StaticCall) && $made->class instanceof Name) {
                $types[] = $made->class->toString();
            }
        }

        return $types;
    }

    /**
     * The class names a type names, through nullable and union types.
     *
     * @param  Node|null  $type
     * @return list<string>
     */
    private static function namesIn(Node|null $type = null): array
    {
        if ($type === null) {
            return [];
        }

        $findInstance = NodeIndex::findInstanceOf([$type], Name::class);

        return array_map(fn (Name $name) => $name->toString(), $findInstance);
    }

    /**
     * The item classes a DataCollectionOf attribute names.
     *
     * @param  array<Node\AttributeGroup>  $groups
     * @return list<string>
     */
    private static function collectedIn(array $groups): array
    {
        $types = [];

        foreach ($groups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === 'DataCollectionOf') {
                    array_push($types, ...self::namesIn($attribute->args[0]->value ?? null));
                }
            }
        }

        return $types;
    }

    /**
     * @param  array<Node\AttributeGroup>  $groups
     * @param  string  $name
     * @return bool
     */
    private static function hasAttribute(array $groups, string $name): bool
    {
        foreach ($groups as $group) {
            if (array_any($group->attrs, fn (Attribute $attribute) => $attribute->name->getLast() === $name)) {
                return true;
            }
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase {};
    }
}
