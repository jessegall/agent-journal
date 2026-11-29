<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan;

use App\Bus\Contracts\CommandHandler;
use App\Stacks\AgentState;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Node\InClassNode;
use ReflectionClass;
use ReflectionMethod;

/**
 * One class of the code: its ancestors, the class that declares the body of each of its methods, and the methods a
 * handler walk starts from: a command handler's handle, and each public method an agent state declares itself.
 *
 * @implements Collector<InClassNode, array{string, list<string>, array<string, string>, list<string>}>
 */
final class HandlerClassCollector implements Collector
{
    private const string HANDLE = 'handle';

    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    /**
     * @return array{string, list<string>, array<string, string>, list<string>}
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $class = $node->getClassReflection();
        $native = $class->getNativeReflection();
        $bodies = [];

        foreach ($native->getMethods() as $method) {
            $bodies[$method->getName()] = $method->getDeclaringClass()->getName();
        }

        return [
            $class->getName(),
            [...$class->getParentClassesNames(), ...array_keys($class->getInterfaces())],
            $bodies,
            $native->isAbstract() || $native->isInterface() ? [] : $this->roots($class->getName(), $native),
        ];
    }

    /**
     * @param  ReflectionClass<object>  $native
     * @return list<string>
     */
    private function roots(string $class, ReflectionClass $native): array
    {
        if ($native->implementsInterface(CommandHandler::class) && $native->hasMethod(self::HANDLE)) {
            $handle = $native->getMethod(self::HANDLE);

            return ["{$handle->getDeclaringClass()->getName()}::{$handle->getName()}"];
        }

        if (! $native->isSubclassOf(AgentState::class)) {
            return [];
        }

        $own = array_filter(
            $native->getMethods(ReflectionMethod::IS_PUBLIC),
            fn (ReflectionMethod $method) => $method->getDeclaringClass()->getName() === $class,
        );

        return array_values(array_map(fn (ReflectionMethod $method) => "{$class}::{$method->getName()}", $own));
    }
}
