<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan;

use App\Bus\Contracts\CommandHandler;
use App\States\AgentState;
use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\Reflector;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Node\InClassNode;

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
     * @return array{string, list<string>, array<string, string>, list<string>}|null
     */
    public function processNode(Node $node, Scope $scope): array|null
    {
        $class = $node->getClassReflection();

        // An anonymous class, or a class no autoloader finds, is never a handler or a state the bus can build.
        if ($class->isAnonymous() || Reflector::find($class->getName())->isEmpty()) {
            return null;
        }

        $reflected = Reflector::of($class->getName());
        $bodies = [];

        foreach ($reflected->methods() as $method) {
            $bodies[$method->name()] = $method->declaringClass()->name();
        }

        return [
            $class->getName(),
            [...$class->getParentClassesNames(), ...array_keys($class->getInterfaces())],
            $bodies,
            $reflected->isAbstract() || $reflected->isInterface() ? [] : $this->roots($class->getName(), $reflected),
        ];
    }

    /**
     * @param  Reflector<object>  $reflected
     * @return list<string>
     */
    private function roots(string $class, Reflector $reflected): array
    {
        if ($reflected->implements(CommandHandler::class) && $reflected->hasMethod(self::HANDLE)) {
            $handle = $reflected->method(self::HANDLE);

            return ["{$handle->declaringClass()->name()}::{$handle->name()}"];
        }

        if (! $reflected->isSubclassOf(AgentState::class)) {
            return [];
        }

        $declared = array_filter(
            $reflected->methods(),
            fn (ReflectedMethod $method) => $method->isPublic() && $method->declaringClass()->name() === $class,
        );

        return array_values(array_map(fn (ReflectedMethod $method) => "{$class}::{$method->name()}", $declared));
    }
}
