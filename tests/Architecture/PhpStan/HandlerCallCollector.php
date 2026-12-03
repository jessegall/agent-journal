<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan;

use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\Events\FactStaging;
use App\Bus\Contracts\GuardedCommandBus;
use App\Bus\Contracts\JournalCommands;
use App\Bus\EntryDispatcher;
use App\Bus\EventUnit;
use App\Bus\Publication;
use App\Support\Reflection\Reflector;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;

/**
 * One call of a production method or closure body: the method it is written in, the methods it reaches, and the hand
 * run of a command or hand publication of a fact it is, if it is one. A closure counts as the method that makes it.
 *
 * @implements Collector<Expr\CallLike, array{string, list<string>, string|null, int}>
 */
final class HandlerCallCollector implements Collector
{
    /**
     * Each bus-capable type, with the methods a handler may not call on it; an empty list refuses every method.
     */
    private const array BUS_METHODS = [
        GuardedCommandBus::class => ['runGuarded', 'guardedReply'],
        CommandBus::class => ['run'],
        EntryDispatcher::class => ['run'],
        EventUnit::class => ['stage'],
        FactStaging::class => [],
        Publication::class => [],
    ];

    /**
     * The start of every JournalCommands method that runs a command.
     */
    private const string JOURNAL_RUN_PREFIX = 'run';

    private const string HAND_PUBLISHER = 'publishAfterCommit';

    public function getNodeType(): string
    {
        return Expr\CallLike::class;
    }

    /**
     * @return array{string, list<string>, string|null, int}|null
     */
    public function processNode(Node $node, Scope $scope): array|null
    {
        $class = $scope->getClassReflection();
        $function = $scope->getFunction();

        if ($class === null || $function === null) {
            return null;
        }

        $caller = "{$class->getName()}::{$function->getName()}";

        return match (true) {
            $node instanceof Expr\MethodCall, $node instanceof Expr\NullsafeMethodCall => $this->methodCall(
                $caller,
                $node,
                $scope,
            ),
            $node instanceof Expr\StaticCall => $this->edges($caller, $this->staticTargets($node, $scope), $node),
            $node instanceof Expr\New_ => $this->edges($caller, $this->constructorTargets($node, $scope), $node),
            default => null,
        };
    }

    /**
     * @return array{string, list<string>, string|null, int}
     */
    private function methodCall(string $caller, Expr\MethodCall|Expr\NullsafeMethodCall $call, Scope $scope): array
    {
        $receiver = $scope->getType($call->var);
        $method = $call->name instanceof Identifier ? $call->name->toString() : null;
        $refused = $this->refusedCall($receiver, $method);

        if ($refused !== null) {
            return [$caller, [], $refused, $call->getStartLine()];
        }

        $targets = $method === null ? [] : $this->targetsOn($receiver->getObjectClassReflections(), $method);

        return [$caller, $targets, null, $call->getStartLine()];
    }

    /**
     * The hand run or hand publication the call is, named by receiver and method; a dynamic method on a bus-capable
     * receiver is refused too, since its method cannot be told.
     */
    private function refusedCall(Type $receiver, string|null $method): string|null
    {
        if ($method === self::HAND_PUBLISHER) {
            return "->{$method}()";
        }

        foreach ([...self::BUS_METHODS, JournalCommands::class => [self::JOURNAL_RUN_PREFIX]] as $type => $methods) {
            if (! new ObjectType($type)->isSuperTypeOf($receiver)->yes()) {
                continue;
            }

            if ($method === null || $this->isRefusedMethod($type, $methods, $method)) {
                return "{$type}::".($method ?? '{dynamic}').'()';
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $methods
     */
    private function isRefusedMethod(string $type, array $methods, string $method): bool
    {
        if ($type === JournalCommands::class) {
            return str_starts_with($method, self::JOURNAL_RUN_PREFIX);
        }

        return $methods === [] || in_array($method, $methods, true);
    }

    /**
     * @return list<string>
     */
    private function staticTargets(Expr\StaticCall $call, Scope $scope): array
    {
        if (! $call->name instanceof Identifier) {
            return [];
        }

        $classes = $call->class instanceof Name
            ? new ObjectType($scope->resolveName($call->class))->getObjectClassReflections()
            : $scope->getType($call->class)->getObjectClassReflections();

        return $this->targetsOn($classes, $call->name->toString());
    }

    /**
     * @return list<string>
     */
    private function constructorTargets(Expr\New_ $new, Scope $scope): array
    {
        return $new->class instanceof Name
            ? $this->targetsOn(new ObjectType($scope->resolveName($new->class))->getObjectClassReflections(), '__construct')
            : [];
    }

    /**
     * Each method the call reaches, named by the class that declares the body it runs.
     *
     * @param  list<ClassReflection>  $classes
     * @return list<string>
     */
    private function targetsOn(array $classes, string $method): array
    {
        $targets = [];

        foreach ($classes as $class) {
            if ($class->isAnonymous() || Reflector::find($class->getName())->isEmpty()) {
                continue;
            }

            $reflected = Reflector::of($class->getName());

            if ($reflected->hasMethod($method)) {
                $body = $reflected->method($method);
                $targets[] = "{$body->declaringClass()->name()}::{$body->name()}";
            }
        }

        return $targets;
    }

    /**
     * @param  list<string>  $targets
     * @return array{string, list<string>, string|null, int}
     */
    private function edges(string $caller, array $targets, Expr\CallLike $call): array
    {
        return [$caller, $targets, null, $call->getStartLine()];
    }
}
