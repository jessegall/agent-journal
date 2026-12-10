<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Assertions;

use App\Deprecated\Bus\Contracts\Events\RepliedAtOnce;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\Reflector;
use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Eloquent\Model;

/**
 * A published fact keeps its shape: its constructor's fields with their types as pinned, received after its command
 * commits, and carrying nothing a queued payload cannot hold.
 */
trait AssertsEventPayloads
{
    /**
     * @param  class-string  $event
     * @param  array<string, string>  $fields
     */
    private function assertKeepsItsPublishedShape(string $event, array $fields): void
    {
        $declaration = Reflector::of($event);
        $declared = [];
        $parameters = $declaration->constructor()
            ->map(fn (ReflectedMethod $constructor) => $constructor->parameters())
            ->getOrElse([]);

        foreach ($parameters as $parameter) {
            $declared[$parameter->name()] = $parameter->type()
                ->map(fn (DeclaredType $type) => $type->text)
                ->getOrElse('');
        }

        $this->assertSame($fields, $declared);
        // A published fact is received after its command commits, never as a question answered at once.
        $this->assertFalse($declaration->implements(RepliedAtOnce::class));
        $this->assertSame([], $this->typesThatCannotQueueIn($event, []));
    }

    /**
     * The classes inside the type, its value objects' properties followed, that a queued payload cannot carry.
     *
     * @param  list<string>  $seen
     * @return list<string>
     */
    private function typesThatCannotQueueIn(string $type, array $seen): array
    {
        $cannotQueue = [Model::class, Container::class, Closure::class];
        $declaration = Reflector::find($type)->filter(fn (Reflector $found) => $found->isClass());

        if (in_array($type, $seen, true) || $declaration->isEmpty()) {
            return [];
        }

        $found = array_values(array_filter($cannotQueue, fn (string $type) => $declaration->get()->is($type)));

        if ($found !== [] || ! (str_starts_with($type, 'App\\') || str_starts_with($type, 'Domain\\'))) {
            return $found === [] ? [] : [$type];
        }

        $inside = [];

        foreach ($declaration->get()->properties() as $property) {
            $propertyType = $property->type()
                ->filter(fn (DeclaredType $declared) => $declared->isNamed() && ! $declared->isBuiltin());

            if ($propertyType->isDefined()) {
                array_push($inside, ...$this->typesThatCannotQueueIn($propertyType->get()->name(), [...$seen, $type]));
            }
        }

        return $inside;
    }
}
