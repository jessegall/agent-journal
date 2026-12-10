<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Results\AfterCommit;
use App\States\Contracts\Events\Event;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use PhpParser\PrettyPrinter\Standard;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every call of a file that raises or listens to an event, with the type of event it passes.
 *
 * @extends ArchitectureValidator<EventCall>
 */
final readonly class EventCallScan extends ArchitectureValidator
{
    private const array EVENT_FACADES = ['Illuminate\\Support\\Facades\\Event', 'Event'];

    /**
     * Each call that raises or listens to an event, and whether it raises.
     */
    private const array FACADE_METHODS = ['listen' => false, 'subscribe' => false, 'dispatch' => true, 'until' => true];

    private const array FACT_FUNCTIONS = ['event', 'broadcast'];

    /**
     * The method that sends a fact after the commit: a dispatcher's afterCommit($fact), or a fact's own afterCommit().
     */
    private const string AFTER_COMMIT = 'afterCommit';

    private const array RECEIVER_METHODS = [
        'listen' => false,
        'subscribe' => false,
        'dispatch' => true,
        'until' => true,
        'raise' => true,
        self::AFTER_COMMIT => true,
    ];

    /**
     * The static calls a class sends itself with through Laravel's Dispatchable traits.
     */
    private const array DISPATCHABLE_METHODS = [
        'dispatch', 'dispatchSync', 'dispatchIf', 'dispatchUnless', 'broadcast',
    ];

    /**
     * The origins of a passed value whose class the code shows.
     */
    private const array SHOWN_CLASSES = [
        ReceiverOrigin::NewRecord,
        ReceiverOrigin::SameClass,
        ReceiverOrigin::OtherClass,
        ReceiverOrigin::OtherQuery,
    ];

    public function key(): string
    {
        return 'event-calls-10';
    }

    public function collect(ParsedFile $file): array
    {
        return self::of($file);
    }

    /**
     * @return list<EventCall>
     */
    public static function of(ParsedFile $file): array
    {
        $calls = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Expr\FuncCall::class) as $call) {
            if (! $call->name instanceof Name || ! in_array($call->name->toLowerString(), self::FACT_FUNCTIONS, true)) {
                continue;
            }

            $calls[] = self::eventCall($file, $call, $call->name->toString().'()', raises: true, takesOnlyEvents: true);
        }

        foreach (NodeIndex::findInstanceOf($file->statements, Expr\StaticCall::class) as $call) {
            if (self::isDispatchableCall($call)) {
                $calls[] = self::dispatchableCall($file, $call);

                continue;
            }

            if (! self::isEventFacadeCall($call) || ! $call->name instanceof Identifier) {
                continue;
            }

            $method = $call->name->toString();
            $calls[] = self::eventCall(
                $file,
                $call,
                "Event::{$method}()",
                self::FACADE_METHODS[$method],
                takesOnlyEvents: true,
            );
        }

        foreach (NodeIndex::findInstanceOf($file->statements, Expr\MethodCall::class) as $call) {
            if (! $call->name instanceof Identifier || ! isset(self::RECEIVER_METHODS[$call->name->toString()])) {
                continue;
            }

            $method = $call->name->toString();
            $calls[] = self::eventCall(
                $file,
                $call,
                "->{$method}()",
                self::RECEIVER_METHODS[$method],
                takesOnlyEvents: $method === 'listen',
            );
        }

        foreach (NodeIndex::findInstanceOf($file->statements, Expr\Yield_::class) as $yield) {
            $call = $yield->value === null ? null : self::eventCall($file, $yield, 'yield', raises: true, takesOnlyEvents: false);

            if ($call !== null && self::isEventSent($call)) {
                $calls[] = $call;
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, Expr\YieldFrom::class) as $yieldFrom) {
            array_push($calls, ...self::eventsYieldedFrom($file, $yieldFrom));
        }

        return [...$calls, ...self::declaredRegistrations($file)];
    }

    /**
     * The value a call sends: its first argument, or the fact itself for a fact deferring itself with afterCommit().
     */
    private static function sentValueOf(Expr\CallLike $call): Expr|null
    {
        $first = $call->getArgs()[0] ?? null;

        if ($first instanceof Arg) {
            return $first->value;
        }

        $defersItself = $call instanceof Expr\MethodCall
            && $call->name instanceof Identifier
            && $call->name->toString() === self::AFTER_COMMIT;

        return $defersItself ? $call->var : null;
    }

    /**
     * Whether the method is an event subscriber's subscribe(Dispatcher).
     */
    private static function isSubscribeMethod(ClassMethod $method): bool
    {
        $type = ($method->params[0] ?? null)?->type;

        return $method->name->toLowerString() === 'subscribe'
            && $type instanceof Name
            && str_ends_with($type->toString(), 'Dispatcher');
    }

    /**
     * An event subscriber class, and a provider's listen or subscribe property that is not empty: both register
     * listeners by hand.
     *
     * @return list<EventCall>
     */
    private static function declaredRegistrations(ParsedFile $file): array
    {
        $registrations = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassMethod::class) as $method) {
            if (self::isSubscribeMethod($method)) {
                $registrations[] = new EventCall(
                    $file->path,
                    $method->getStartLine(),
                    'subscribe(Dispatcher)',
                    false,
                    false,
                    EventArgument::Other,
                    'an event subscriber',
                );
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, Property::class) as $property) {
            $name = $property->props[0]->name->toString();
            $default = $property->props[0]->default;

            if (in_array($name, ['listen', 'subscribe'], true)
                && $default instanceof Expr\Array_
                && $default->items !== []) {
                $registrations[] = new EventCall(
                    $file->path,
                    $property->getStartLine(),
                    "\${$name}",
                    false,
                    false,
                    EventArgument::Other,
                    "a {$name} property",
                );
            }
        }

        return $registrations;
    }

    /**
     * A class sending itself, such as TaskClosed::dispatch($id) on a class with Laravel's Dispatchable trait.
     */
    private static function isDispatchableCall(Expr\StaticCall $call): bool
    {
        return $call->class instanceof Name
            && ! in_array($call->class->toString(), [...self::EVENT_FACADES, 'self', 'static', 'parent'], true)
            && $call->name instanceof Identifier
            && in_array($call->name->toString(), self::DISPATCHABLE_METHODS, true);
    }

    private static function dispatchableCall(ParsedFile $file, Expr\StaticCall $call): EventCall
    {
        $class = $call->class instanceof Name ? $call->class->toString() : '';
        $method = $call->name instanceof Identifier ? $call->name->toString() : '';

        $startLine = $call->getStartLine();
        $site = self::siteOf($call);

        return new EventCall(
            $file->path,
            $startLine,
            "{$class}::{$method}()",
            true,
            false,
            EventArgument::Other,
            $class,
            $class,
            null,
            $site,
        );
    }

    private static function isEventFacadeCall(Expr\StaticCall $call): bool
    {
        return $call->class instanceof Name
            && in_array($call->class->toString(), self::EVENT_FACADES, true)
            && $call->name instanceof Identifier
            && isset(self::FACADE_METHODS[$call->name->toString()]);
    }

    /**
     * Whether a yield sends an event: its value is an event the code shows, or a method's returned event.
     */
    private static function isEventSent(EventCall $call): bool
    {
        $class = $call->eventClass;

        return $call->eventMethod !== null || ($class !== null && ParsedFile::extendsType($class, Event::class));
    }

    /**
     * The events a yield from sends through a method of its own class: every event that method makes.
     *
     * @return list<EventCall>
     */
    private static function eventsYieldedFrom(ParsedFile $file, Expr\YieldFrom $yieldFrom): array
    {
        $source = $yieldFrom->expr;
        $type = self::classOf($yieldFrom);
        $isMethodOfThis = $source instanceof Expr\MethodCall && $source->var instanceof Expr\Variable
            && $source->var->name === 'this' && $source->name instanceof Identifier;

        if (! $isMethodOfThis || $type === null) {
            return [];
        }

        $method = $type->getMethod($source->name->toString());
        $made = NodeIndex::findInstanceOf($method->stmts ?? [], Expr\New_::class);
        $events = array_filter($made, self::makesEvent(...));

        $calls = [];

        foreach ($events as $event) {
            $calls[] = self::yieldedEventCall($file, $yieldFrom, $event);
        }

        return $calls;
    }

    private static function classOf(Node $node): ClassLike|null
    {
        $parent = $node->getAttribute('parent');

        while ($parent instanceof Node && ! $parent instanceof ClassLike) {
            $parent = $parent->getAttribute('parent');
        }

        return $parent instanceof ClassLike ? $parent : null;
    }

    private static function makesEvent(Expr\New_ $made): bool
    {
        return $made->class instanceof Name && ParsedFile::extendsType($made->class->toString(), Event::class);
    }

    private static function yieldedEventCall(ParsedFile $file, Expr\YieldFrom $yieldFrom, Expr\New_ $event): EventCall
    {
        $class = $event->class instanceof Name ? $event->class->toString() : null;

        $startLine = $yieldFrom->getStartLine();
        $argument = self::argumentType($event, $yieldFrom);
        $eventText = self::eventText($event);
        $site = self::siteOf($yieldFrom);

        return new EventCall(
            $file->path,
            $startLine,
            'yield from',
            true,
            false,
            $argument,
            $eventText,
            $class,
            null,
            $site,
        );
    }

    /**
     * The value a yield sends: the fact inside new AfterCommit(...), or the value itself.
     */
    private static function yieldedValueOf(Expr\Yield_ $yield): Expr|null
    {
        $value = $yield->value;
        $isAfterCommit = $value instanceof Expr\New_ && $value->class instanceof Name
            && $value->class->toString() === AfterCommit::class
            && isset($value->args[0]) && $value->args[0] instanceof Arg;

        return $isAfterCommit ? $value->args[0]->value : $value;
    }

    private static function eventCall(
        ParsedFile $file,
        Expr\CallLike|Expr\Yield_ $call,
        string $label,
        bool $raises,
        bool $takesOnlyEvents,
    ): EventCall {
        $event = $call instanceof Expr\Yield_ ? self::yieldedValueOf($call) : self::sentValueOf($call);

        [$eventClass, $eventMethod] = $event === null ? [null, null] : self::sentEventOf($event, $call);

        $startLine = $call->getStartLine();
        $argument = self::argumentType($event, $call);
        $eventText = self::eventText($event);
        $site = self::siteOf($call);

        return new EventCall(
            $file->path,
            $startLine,
            $label,
            $raises,
            $takesOnlyEvents,
            $argument,
            $eventText,
            $eventClass,
            $eventMethod,
            $site,
        );
    }

    /**
     * The class of the event passed where the code shows it, through a variable, a typed parameter, new or a static
     * factory on the class, or else the method whose returned value is passed.
     *
     * @return array{string|null, string|null}
     */
    private static function sentEventOf(Expr $event, Node $call): array
    {
        [$type, $method] = self::enclosingOf($call);

        if ($type === null || $method === null) {
            $made = $event instanceof Expr\New_ && $event->class instanceof Name ? $event->class->toString() : null;

            return [$made, null];
        }

        $receivers = MethodReceiverReader::of($type, false, $method);
        $value = $receivers->valueOf($event);
        $isReturned = ($value instanceof Expr\MethodCall || $value instanceof Expr\NullsafeMethodCall)
            && $value->name instanceof Identifier;

        if ($isReturned) {
            return [null, $value->name->toString()];
        }

        $receiver = $receivers->receiverOf($value);

        return [in_array($receiver->origin, self::SHOWN_CLASSES, true) ? $receiver->class : null, null];
    }

    /**
     * The class and method the call stands in, Class::method, or the file's top level.
     */
    private static function siteOf(Node $call): string
    {
        [$type, $method] = self::enclosingOf($call);

        $name = $method === null ? '' : $method->name->toString();

        return $type === null ? '' : ModelWriteScan::shortName($type)."::{$name}";
    }

    /**
     * @return array{string|null, ClassMethod|null}
     */
    private static function enclosingOf(Node $node): array
    {
        $method = null;
        $parent = $node->getAttribute('parent');

        while ($parent instanceof Node && ! $parent instanceof ClassLike) {
            $method ??= $parent instanceof ClassMethod ? $parent : null;
            $parent = $parent->getAttribute('parent');
        }

        $type = $parent instanceof ClassLike ? $parent->namespacedName?->toString() : null;

        return [$type, $method];
    }

    private static function argumentType(Expr|null $event, Node $call): EventArgument
    {
        return match (true) {
            $event instanceof String_ => EventArgument::String,
            $event instanceof Expr\Array_ && self::holdsOnlyStrings($event) => EventArgument::StringList,
            $event instanceof Expr\ClassConstFetch
                && $event->class instanceof Name
                && $event->name instanceof Identifier
                && $event->name->toLowerString() === 'class' => EventArgument::ClassName,
            $event instanceof Expr\Variable
                && $event->name === self::listenerParameter($call) => EventArgument::ListenerParameter,
            default => EventArgument::Other,
        };
    }

    private static function holdsOnlyStrings(Expr\Array_ $eventNames): bool
    {
        foreach ($eventNames->items as $eventNameItem) {
            if (! $eventNameItem->value instanceof String_) {
                return false;
            }
        }

        return $eventNames->items !== [];
    }

    /**
     * The name of the typed event parameter of the handle method the call stands in, if it stands in one.
     */
    private static function listenerParameter(Node $node): string|null
    {
        $method = $node->getAttribute('parent');

        while ($method instanceof Node && ! $method instanceof ClassMethod) {
            $method = $method->getAttribute('parent');
        }

        if (! $method instanceof ClassMethod) {
            return null;
        }

        $parameter = $method->params[0] ?? null;

        if ($parameter === null || ! $parameter->type instanceof Name || ! $parameter->var instanceof Expr\Variable) {
            return null;
        }

        if ($method->name->toLowerString() !== 'handle' && ! StateEventParameter::matches($parameter)) {
            return null;
        }

        return is_string($parameter->var->name) ? $parameter->var->name : null;
    }

    private static function eventText(Expr|null $event = null): string
    {
        return match (true) {
            $event === null => '',
            $event instanceof String_ => $event->value,
            $event instanceof Expr\ClassConstFetch && $event->class instanceof Name => $event->class->toString(),
            default => new Standard()->prettyPrintExpr($event),
        };
    }
}
