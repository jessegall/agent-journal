<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Reflection\Reflector;
use App\Engine\States\ActorState;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\ScanCache\ReadNote;

/**
 * Identifies a state event parameter: the first parameter of a state's method, typed with an event.
 */
final class StateEventParameter
{
    /**
     * @param  Param  $parameter
     * @return bool
     */
    public static function matches(Param $parameter): bool
    {
        if (! $parameter->type instanceof Name || ! self::isEvent($parameter->type->toString())) {
            return false;
        }

        $method = $parameter->getAttribute('parent');

        if (! $method instanceof ClassMethod || $method->params[0] !== $parameter) {
            return false;
        }

        $class = $method->getAttribute('parent');

        if (! $class instanceof ClassLike || ! isset($class->namespacedName)) {
            return false;
        }

        $name = $class->namespacedName->toString();

        $declared = ParsedFile::isLoadable($name) ? ParsedFile::reflectionOf($name) : null;

        return $declared !== null && ($declared->isSubclassOf(ActorState::class) || $declared->isTrait());
    }

    /**
     * Whether the type is an event: a bus message that is no command.
     */
    private static function isEvent(string $type): bool
    {
        ReadNote::addClass($type);

        $reflector = Reflector::factory();

        return $reflector->isSubclassOf($type, BusMessage::class) && ! $reflector->isSubclassOf($type, Command::class);
    }
}
