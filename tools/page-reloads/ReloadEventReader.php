<?php

declare(strict_types=1);

namespace Tools\PageReloads;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\RecordReader;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Chat\Attributes\ListsRecords;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;
use PropertyHookType;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionClassConstant;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionProperty;

/**
 * Finds the event groups that reload a property of a page: from its attribute, or, for one that works them out itself,
 * from the code of its getter and the methods that code calls.
 */
final class ReloadEventReader
{
    /**
     * How many calls deep the code of a getter is followed.
     */
    private const int DEEPEST_CALL = 4;

    /**
     * The method that gives the events of records known only while the page is read, each only as it happens in them.
     */
    private const string EVENTS_OF_RECORDS = 'eventsOf';

    /**
     * The methods that name event groups only as they happen in a record.
     */
    private const array PLACING_METHODS = ['liveReadAt', 'broadcastNameAt', 'broadcastNamesAt'];

    /**
     * The parsed statements of each file read so far.
     *
     * @var array<string, list<Node>>
     */
    private array $files = [];

    /**
     * The event groups by their name; none for a property that is never reloaded by itself.
     *
     * @param  ReflectionClass<object>  $page
     * @param  ReflectionProperty  $property
     * @return array<string, ReloadEvent>
     */
    public function eventsOf(ReflectionClass $page, ReflectionProperty $property): array
    {
        foreach ($property->getAttributes(DataResolver::class) as $attribute) {
            $resolver = $attribute->newInstance();
            $isPlaced = is_subclass_of($attribute->getArguments()[0], PlacedResolver::class);

            return $this->named($resolver->reloadSignals, $isPlaced);
        }

        foreach ($property->getAttributes(RecordReader::class) as $attribute) {
            $request = new ReflectionMethod($attribute->newInstance()->request, 'record');

            $records = array_filter(
                explode('|', (string) $request->getReturnType()),
                static fn (string $record): bool => class_exists($record) || interface_exists($record),
            );

            return $this->named(array_merge(...array_map($this->signalsOf(...), $records)), false);
        }

        $getter = $property->getHook(PropertyHookType::Get);

        return $getter instanceof ReflectionMethod ? $this->eventsInGetter($page, $property) : [];
    }

    /**
     * The event groups the getter of the property names.
     *
     * @param  ReflectionClass<object>  $page
     * @param  ReflectionProperty  $property
     * @return array<string, ReloadEvent>
     */
    private function eventsInGetter(ReflectionClass $page, ReflectionProperty $property): array
    {
        foreach ($this->sourcesOf($property->getDeclaringClass()) as $source) {
            $found = new NodeFinder()->findFirst(
                $this->statementsOf($source),
                static fn (Node $node): bool => $node instanceof Node\Stmt\Property
                    && $node->props[0]->name->toString() === $property->getName(),
            );

            if ($found !== null) {
                return $this->eventsIn($found, $page, $source, false, 0);
            }
        }

        return [];
    }

    /**
     * The event groups the code names, and those of the methods it calls on its own page or on what the page holds.
     *
     * @param  Node  $code
     * @param  ReflectionClass<object>  $page
     * @param  ReflectionClass<object>  $source
     * @param  bool  $isPlaced
     * @param  int  $depth
     * @return array<string, ReloadEvent>
     */
    private function eventsIn(Node $code, ReflectionClass $page, ReflectionClass $source, bool $isPlaced, int $depth): array
    {
        $finder = new NodeFinder();
        $calls = $finder->findInstanceOf([$code], Expr\StaticCall::class);
        $names = array_map(static fn (Expr\StaticCall $call): string => (string) ($call->name->name ?? ''), $calls);
        $isPlaced = $isPlaced || array_intersect($names, self::PLACING_METHODS) !== [];
        $groups = [];

        foreach ($finder->findInstanceOf([$code], Expr\ClassConstFetch::class) as $fetch) {
            if (! $fetch->name instanceof Node\Identifier) {
                continue;
            }

            $class = $this->classOf($fetch->class, $source);
            $constant = $fetch->name->toString();

            $named = $constant === 'class' ? [$class] : (array) new ReflectionClassConstant($class, $constant)->getValue();

            array_push($groups, ...array_values($named));
        }

        $events = $this->named(array_filter($groups, is_string(...)), $isPlaced);

        if ($depth === self::DEEPEST_CALL) {
            return $events;
        }

        foreach ($finder->findInstanceOf([$code], Expr\MethodCall::class) as $call) {
            $events += $this->eventsOfCall($call, $page, $isPlaced, $depth);
        }

        return $events;
    }

    /**
     * The event groups of a method called in the code.
     *
     * @param  Expr\MethodCall  $call
     * @param  ReflectionClass<object>  $page
     * @param  bool  $isPlaced
     * @param  int  $depth
     * @return array<string, ReloadEvent>
     */
    private function eventsOfCall(Expr\MethodCall $call, ReflectionClass $page, bool $isPlaced, int $depth): array
    {
        $name = $call->name instanceof Node\Identifier ? $call->name->toString() : '';

        $owner = $this->ownerOf($call->var, $page);

        if ($name === 'signalsOf' || ($name === 'reloadSignals' && $owner === null)) {
            return $this->eventsOfListed($page, $isPlaced);
        }

        if ($name === self::EVENTS_OF_RECORDS) {
            return ['' => new ReloadEvent('events of the records it shows', true)];
        }

        if ($owner === null || ! $owner->hasMethod($name)) {
            return [];
        }

        $method = $owner->getMethod($name);
        $body = $this->bodyOf($method);

        return $body === null ? [] : $this->eventsIn($body, $owner, $method->getDeclaringClass(), $isPlaced, $depth + 1);
    }

    /**
     * The event groups of the records the page lists, named by its attribute or by the query it makes.
     *
     * @param  ReflectionClass<object>  $page
     * @param  bool  $isPlaced
     * @return array<string, ReloadEvent>
     */
    private function eventsOfListed(ReflectionClass $page, bool $isPlaced): array
    {
        $models = array_map(
            static fn (ReflectionAttribute $attribute): string => $attribute->newInstance()->model,
            $page->getAttributes(ListsRecords::class),
        );

        $query = $page->hasMethod('query') ? $this->bodyOf($page->getMethod('query')) : null;

        foreach ($query === null ? [] : new NodeFinder()->findInstanceOf([$query], Expr\StaticCall::class) as $call) {
            $models[] = $this->classOf($call->class, $page);
        }

        $signals = array_map($this->signalsOf(...), $models);

        return $this->named(array_merge(...$signals), $isPlaced);
    }

    /**
     * The class of what a method is called on: the page itself or a property of it.
     *
     * @param  Expr  $on
     * @param  ReflectionClass<object>  $page
     * @return ReflectionClass<object>|null
     */
    private function ownerOf(Expr $on, ReflectionClass $page): ReflectionClass|null
    {
        if ($on instanceof Expr\Variable && $on->name === 'this') {
            return $page;
        }

        $isOwnProperty = $on instanceof Expr\PropertyFetch && $on->var instanceof Expr\Variable && $on->var->name === 'this';
        $name = $isOwnProperty && $on->name instanceof Node\Identifier ? $on->name->toString() : '';

        if ($name === '' || ! $page->hasProperty($name)) {
            return null;
        }

        $type = $page->getProperty($name)->getType();

        if (! $type instanceof ReflectionNamedType) {
            return null;
        }

        $class = $type->getName();

        if (class_exists($class) || interface_exists($class)) {
            return new ReflectionClass($class);
        }

        return null;
    }

    /**
     * The statement of the method in its file.
     */
    private function bodyOf(ReflectionMethod $method): Node|null
    {
        if ($method->getFileName() === false) {
            return null;
        }

        return new NodeFinder()->findFirst(
            $this->statementsIn($method->getFileName()),
            static fn (Node $node): bool => $node instanceof Node\Stmt\ClassMethod
                && $node->name->toString() === $method->getName(),
        );
    }

    /**
     * The class with its traits, any of which can declare a property of it.
     *
     * @param  ReflectionClass<object>  $class
     * @return list<ReflectionClass<object>>
     */
    private function sourcesOf(ReflectionClass $class): array
    {
        $sources = [$class];

        foreach ($class->getTraits() as $trait) {
            array_push($sources, ...$this->sourcesOf($trait));
        }

        return $sources;
    }

    /**
     * The name in the code as a class, with self and static as the class it stands in.
     *
     * @param  Node  $name
     * @param  ReflectionClass<object>  $source
     * @return class-string
     */
    private function classOf(Node $name, ReflectionClass $source): string
    {
        if (! $name instanceof Node\Name) {
            return $source->getName();
        }

        $class = $name->toString();

        if (class_exists($class) || interface_exists($class)) {
            return $class;
        }

        return $source->getName();
    }

    /**
     * The event groups the class names in its #[ReloadSignal].
     *
     * @param  class-string  $class
     * @return list<string>
     */
    private function signalsOf(string $class): array
    {
        $signals = new ReflectionClass($class)->getAttributes(ReloadSignal::class);

        return array_merge(...array_map(static fn (ReflectionAttribute $signal): array => $signal->newInstance()->groups, $signals));
    }

    /**
     * The classes that are events, each by its short name.
     *
     * @param  array<string>  $classes
     * @param  bool  $isPlaced
     * @return array<string, ReloadEvent>
     */
    private function named(array $classes, bool $isPlaced): array
    {
        $events = [];

        foreach ($classes as $class) {
            if (is_subclass_of($class, BusMessage::class) && ! is_subclass_of($class, Command::class)) {
                $reflection = new ReflectionClass($class);
                $name = $reflection->getShortName();

                $events[$name] = new ReloadEvent($name, $isPlaced && $reflection->getAttributes(PlacedIn::class) !== []);
            }
        }

        return $events;
    }

    /**
     * The parsed code of the class's file.
     *
     * @param  ReflectionClass<object>  $class
     * @return list<Node>
     */
    private function statementsOf(ReflectionClass $class): array
    {
        return $this->statementsIn((string) $class->getFileName());
    }

    /**
     * The parsed code of the file, with every class by its whole name.
     *
     * @param  string  $file
     * @return list<Node>
     */
    private function statementsIn(string $file): array
    {
        return $this->files[$file] ??= array_values(new NodeTraverser(new NameResolver(), new ReadClosureRemover())->traverse(
            new ParserFactory()->createForHostVersion()->parse((string) file_get_contents($file)) ?? [],
        ));
    }
}
