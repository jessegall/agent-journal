<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Finds the values of the Data classes that are written out where leaving them out gives the same: the items of
 * ::from([...]), the calls of a builder chain, and the defaults no new needs.
 *
 * @phpstan-type ValueFact array{name: string, leftOut: string|null, default: string|null, types: list<string>, line: int}
 * @phpstan-type ClassFact array{type: 'class', name: string, parent: string|null, values: list<ValueFact>|null}
 * @phpstan-type ItemFact array{type: 'item', name: string, value: string, written: string, line: int}
 * @phpstan-type NewFact array{type: 'new', name: string, places: int, names: list<string>, isWhole: bool}
 * @phpstan-type IncomingFact array{type: 'incoming', name: string}
 * @phpstan-type Fact ClassFact|ItemFact|NewFact|IncomingFact
 */
final class OmittedValueFinder
{
    /**
     * The base of the classes whose ::from() fills in what was left out.
     */
    private const string DATA = 'App\Engine\Data\JournalData';

    /**
     * The base of the commands, whose Data comes from a page, a tool or an agent.
     */
    private const string COMMAND = 'App\Engine\Bus\Command';

    /**
     * A default that is not what a left-out value gets.
     */
    private const string DIFFERING_DEFAULT = 'differing';

    /**
     * The word for null, which only an Option takes as left out.
     */
    private const string NOTHING = 'null';

    /**
     * The classes with their constructor values, by name, each with its file.
     *
     * @var array<string, array{string, ClassFact}>
     */
    private array $classes = [];

    /**
     * The names of the Data classes that come in through a command or a request.
     *
     * @var array<string, true>
     */
    private array $incoming = [];

    /**
     * The values some new leaves out, by class and name.
     *
     * @var array<string, true>
     */
    private array $neededDefaults = [];

    /**
     * The empty items given to the Data classes, each with its file.
     *
     * @var list<array{string, ItemFact}>
     */
    private array $items = [];

    /**
     * @param  array<string, list<Fact>>  $facts  the facts of each file, by its path
     */
    public function __construct(array $facts)
    {
        $news = [];
        $requested = [];

        foreach ($facts as $path => $found) {
            foreach ($found as $fact) {
                match ($fact['type']) {
                    'class' => $this->classes[$fact['name']] = [$path, $fact],
                    'item' => $this->items[] = [$path, $fact],
                    'new' => $news[] = $fact,
                    'incoming' => $requested[] = $fact['name'],
                };
            }
        }

        $commands = array_filter(array_keys($this->classes), $this->standsOn(?, self::COMMAND));

        foreach ([...$requested, ...$commands] as $name) {
            $this->addIncoming($name);
        }

        foreach ($news as $new) {
            $this->noteNeededDefaults($new);
        }
    }

    /**
     * What the file says of the Data classes: their constructor values, the items given to ::from(), each new and the
     * classes a request fills.
     *
     * @param  array<Node>  $statements
     * @return list<Fact>
     */
    public static function factsIn(array $statements): array
    {
        $facts = array_map(self::classFactOf(...), NodeIndex::findInstanceOf($statements, Class_::class));

        foreach (NodeIndex::findInstanceOf($statements, StaticCall::class) as $call) {
            array_push($facts, ...self::callFactsOf($call));
        }

        foreach (NodeIndex::findInstanceOf($statements, MethodCall::class) as $call) {
            $facts[] = self::setterFactOf($call);
        }

        foreach (NodeIndex::findInstanceOf($statements, New_::class) as $new) {
            $name = $new->class instanceof Name ? self::classNamed($new->class, $new) : null;

            if ($name !== null) {
                $facts[] = self::newFactOf($name, $new->args);
            }
        }

        return array_values(array_filter($facts));
    }

    /**
     * The items of ::from([...]) and the calls of a builder chain that give a value what it gets when it is left out, each with its file, its line and
     * the value's name.
     *
     * @return list<array{string, int, string}>
     */
    public function items(): array
    {
        $items = [];

        foreach ($this->items as [$path, $fact]) {
            $class = $this->declaringClassOf($fact['name']);
            $value = $class === null ? null : self::valueNamed($class, $fact['value']);

            if ($value !== null && $this->standsOn($fact['name'], self::DATA) && self::isLeftOut($value, $fact['written'])) {
                $items[] = [$path, $fact['line'], "{$class['name']}::\${$value['name']}"];
            }
        }

        return $items;
    }

    /**
     * The defaults of the Data classes that can go, each with its file, its line and the value's name: what a left-out
     * value gets, needed by no new, with no default before it that stays.
     *
     * @return list<array{string, int, string}>
     */
    public function defaults(): array
    {
        $defaults = [];

        foreach ($this->classes as $name => [$path, $class]) {
            if (! $this->standsOn($name, self::DATA)) {
                continue;
            }

            foreach ($class['values'] ?? [] as $value) {
                if ($value['default'] === null) {
                    continue;
                }

                if (! $this->canLoseDefault($name, $value)) {
                    break;
                }

                $defaults[] = [$path, $value['line'], "{$name}::\${$value['name']}"];
            }
        }

        return $defaults;
    }

    /**
     * Whether nothing needs the value's default.
     *
     * @param  string  $class
     * @param  ValueFact  $value
     * @return bool
     */
    private function canLoseDefault(string $class, array $value): bool
    {
        $saysLeftOut = $value['default'] === $value['leftOut'];
        $isOption = $value['leftOut'] === LeftOutValue::None->name;
        $isNeeded = isset($this->neededDefaults["{$class}::{$value['name']}"]);

        return $saysLeftOut && ! $isNeeded && ($isOption || ! isset($this->incoming[$class]));
    }

    /**
     * Whether the written value is what the value gets when it is left out.
     *
     * @param  ValueFact  $value
     * @param  string  $written
     * @return bool
     */
    private static function isLeftOut(array $value, string $written): bool
    {
        $isNothing = $written === self::NOTHING && $value['leftOut'] === LeftOutValue::None->name;
        $keepsDefault = $value['default'] === null || $value['default'] === $value['leftOut'];

        return $keepsDefault && $value['leftOut'] !== null && ($isNothing || $written === $value['leftOut']);
    }

    /**
     * Notes that the class comes in, with the Data classes its values hold.
     */
    private function addIncoming(string $name): void
    {
        if (isset($this->incoming[$name])) {
            return;
        }

        $this->incoming[$name] = true;

        foreach ($this->classes[$name][1]['values'] ?? [] as $value) {
            foreach ($value['types'] as $type) {
                if (isset($this->classes[$type])) {
                    $this->addIncoming($type);
                }
            }
        }
    }

    /**
     * Notes the values the new leaves to their defaults.
     *
     * @param  NewFact  $new
     */
    private function noteNeededDefaults(array $new): void
    {
        $class = $this->declaringClassOf($new['name']);

        foreach ($class['values'] ?? [] as $position => $value) {
            $isGiven = $new['isWhole'] && ($position < $new['places'] || in_array($value['name'], $new['names'], true));

            if (! $isGiven) {
                $this->neededDefaults["{$class['name']}::{$value['name']}"] = true;
            }
        }
    }

    /**
     * The class whose constructor builds the class: itself, or the nearest above it that has one.
     *
     * @param  string  $name
     * @return ClassFact|null
     */
    private function declaringClassOf(string $name): array|null
    {
        $class = $this->classes[$name][1] ?? null;

        while ($class !== null && $class['values'] === null) {
            $class = $this->classes[$class['parent'] ?? ''][1] ?? null;
        }

        return $class;
    }

    /**
     * Whether the class extends the base, at any depth.
     */
    private function standsOn(string $name, string $base): bool
    {
        $parent = $this->classes[$name][1]['parent'] ?? null;

        while ($parent !== null && $parent !== $base) {
            $parent = $this->classes[$parent][1]['parent'] ?? null;
        }

        return $parent === $base;
    }

    /**
     * The value of the class with the name.
     *
     * @param  ClassFact  $class
     * @param  string  $name
     * @return ValueFact|null
     */
    private static function valueNamed(array $class, string $name): array|null
    {
        return array_find($class['values'] ?? [], static fn (array $value): bool => $value['name'] === $name);
    }

    /**
     * The class with its constructor values; null for a class without a name.
     *
     * @param  Class_  $class
     * @return ClassFact|null
     */
    private static function classFactOf(Class_ $class): array|null
    {
        if ($class->namespacedName === null) {
            return null;
        }

        $constructor = $class->getMethod('__construct');

        return [
            'type' => 'class',
            'name' => $class->namespacedName->toString(),
            'parent' => $class->extends === null ? null : self::nameOf($class->extends),
            'values' => $constructor === null ? null : array_values(array_map(self::valueFactOf(...), $constructor->params)),
        ];
    }

    /**
     * The constructor value with what it gets when it is left out, its default and the classes its type names.
     *
     * @param  Param  $parameter
     * @return ValueFact
     */
    private static function valueFactOf(Param $parameter): array
    {
        $names = NodeIndex::findInstanceOf([$parameter], Name::class);
        $default = $parameter->default === null ? null : LeftOutValue::writtenBy($parameter->default)->name ?? self::DIFFERING_DEFAULT;

        return [
            'name' => $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : '',
            'leftOut' => LeftOutValue::ofParameter($parameter)?->name,
            'default' => $default,
            'types' => array_map(self::nameOf(...), $names),
            'line' => $parameter->getStartLine(),
        ];
    }

    /**
     * What a static call says: the empty items of a ::from([...]), the class a ::from($request) fills, or the arguments
     * of a parent::__construct().
     *
     * @param  StaticCall  $call
     * @return list<Fact>
     */
    private static function callFactsOf(StaticCall $call): array
    {
        $name = $call->class instanceof Name ? self::classNamed($call->class, $call) : null;
        $method = $call->name instanceof Identifier ? $call->name->toString() : null;

        if ($name === null) {
            return [];
        }

        if ($method === '__construct') {
            return [self::newFactOf($name, $call->args)];
        }

        $given = $method === 'from' && ($call->args[0] ?? null) instanceof Arg ? $call->args[0]->value : null;

        if ($given instanceof Array_) {
            return self::itemFactsOf($name, $given);
        }

        if ($given !== null && self::isOfRequest($given)) {
            return [[
                'type' => 'incoming',
                'name' => $name,
            ]];
        }

        return [];
    }

    /**
     * The items of the array that are null or an empty value; none when every item is, as the array then says what the
     * build is about.
     *
     * @param  string  $class
     * @param  Array_  $array
     * @return list<ItemFact>
     */
    private static function itemFactsOf(string $class, Array_ $array): array
    {
        $facts = [];

        foreach ($array->items as $item) {
            $written = self::emptyValueIn($item->value);

            if ($item->key instanceof String_ && $written !== null) {
                $facts[] = [
                    'type' => 'item',
                    'name' => $class,
                    'value' => $item->key->value,
                    'written' => $written,
                    'line' => $item->getStartLine(),
                ];
            }
        }

        if (count($facts) === count($array->items)) {
            return [];
        }

        return $facts;
    }

    /**
     * The call of a builder chain that sets null or an empty value; null for any other call.
     *
     * @param  MethodCall  $call
     * @return ItemFact|null
     */
    private static function setterFactOf(MethodCall $call): array|null
    {
        $argument = count($call->args) === 1 && $call->args[0] instanceof Arg ? $call->args[0] : null;
        $written = $argument === null ? null : self::emptyValueIn($argument->value);
        $class = $written === null ? null : self::builtClassOf($call);

        if ($class === null || ! $call->name instanceof Identifier) {
            return null;
        }

        return [
            'type' => 'item',
            'name' => $class,
            'value' => $call->name->toString(),
            'written' => $written,
            'line' => $call->name->getStartLine(),
        ];
    }

    /**
     * The class whose ::builder() starts the chain the call stands in; null for any other chain.
     */
    private static function builtClassOf(MethodCall $call): string|null
    {
        $start = $call->var;

        while ($start instanceof MethodCall) {
            $start = $start->var;
        }

        $isBuilder = $start instanceof StaticCall && $start->name instanceof Identifier && $start->name->toString() === 'builder';

        if ($isBuilder && $start->class instanceof Name) {
            return self::classNamed($start->class, $start);
        }

        return null;
    }

    /**
     * The empty value the expression writes, null included, by its word; null for any other value.
     */
    private static function emptyValueIn(Expr $value): string|null
    {
        $isNothing = $value instanceof ConstFetch && $value->name->toLowerString() === self::NOTHING;

        if ($isNothing) {
            return self::NOTHING;
        }

        return LeftOutValue::writtenBy($value)?->name;
    }

    /**
     * The values a new gives, by place and by name; one with a spread or a placeholder is not whole.
     *
     * @param  string  $class
     * @param  array<Node>  $arguments
     * @return NewFact
     */
    private static function newFactOf(string $class, array $arguments): array
    {
        $given = array_filter(
            $arguments,
            static fn (Node $argument): bool => $argument instanceof Arg && ! $argument->unpack,
        );
        $named = array_filter($given, static fn (Arg $argument): bool => $argument->name !== null);

        return [
            'type' => 'new',
            'name' => $class,
            'places' => count($given) - count($named),
            'names' => array_values(array_map(static fn (Arg $argument): string => (string) $argument->name, $named)),
            'isWhole' => count($given) === count($arguments),
        ];
    }

    /**
     * Whether the value is a request a page or a tool was sent, or what a call on one gives.
     */
    private static function isOfRequest(Expr $value): bool
    {
        while ($value instanceof MethodCall) {
            $value = $value->var;
        }

        $function = $value->getAttribute('parent');

        while ($function instanceof Node && ! $function instanceof FunctionLike) {
            $function = $function->getAttribute('parent');
        }

        if (! $value instanceof Variable || ! $function instanceof FunctionLike) {
            return false;
        }

        return array_any($function->getParams(), static fn (Param $parameter): bool => $parameter->var instanceof Variable
            && $parameter->var->name === $value->name
            && $parameter->type instanceof Name
            && str_ends_with($parameter->type->getLast(), 'Request'));
    }

    /**
     * The full name of the class the name stands for where it is written: the class around it for self and static, the
     * one that class extends for parent.
     */
    private static function classNamed(Name $name, Node $at): string|null
    {
        $class = $at->getAttribute('parent');

        while ($class instanceof Node && ! $class instanceof Class_) {
            $class = $class->getAttribute('parent');
        }

        return match ($name->toLowerString()) {
            'self', 'static' => $class?->namespacedName?->toString(),
            'parent' => $class?->extends === null ? null : self::nameOf($class->extends),
            default => self::nameOf($name),
        };
    }

    /**
     * The full name the name stands for.
     */
    private static function nameOf(Name $name): string
    {
        return $name->getAttribute('resolvedName', $name)->toString();
    }
}
