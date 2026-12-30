<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\Contracts\StagedData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\ReflectedProperty;

/**
 * A command on its way through the bus's middleware: the command, its handler, and what the middleware fills in: the
 * arguments for the handler's handle() and the actor an authenticated command runs as, read once for the whole way.
 */
final readonly class CommandCall
{
    /**
     * @param  Command  $command
     * @param  class-string<CommandHandler>  $handler
     * @param  list<mixed>  $arguments
     * @param  list<StagedData>  $staged  what the handler staged for the command
     * @param  Option<Actor>  $actor
     */
    public function __construct(
        public Command $command,
        public string $handler,
        public array $arguments = [],
        public array $staged = [],
        public Option $actor = new None(),
    ) {}

    /**
     * Gives the same envelope with another command in it.
     */
    public function withCommand(Command $command): self
    {
        return clone ($this, ['command' => $command]);
    }

    /**
     * Gives the same envelope with the actor its command runs as.
     */
    public function withActor(Actor $actor): self
    {
        return clone ($this, ['actor' => new Some($actor)]);
    }

    /**
     * Gives the same envelope with the handler's arguments set.
     *
     * @param  list<mixed>  $arguments
     * @return self
     */
    public function withArguments(array $arguments): self
    {
        return clone ($this, ['arguments' => $arguments]);
    }

    /**
     * The command, else the first of its public properties or of what was staged, that is of the class.
     *
     * @param  class-string  $class
     * @param  list<ReflectedProperty>  $properties
     * @return Option<object>
     */
    public function firstOfClass(string $class, array $properties): Option
    {
        $candidates = [$this->command];

        foreach ($properties as $property) {
            $candidates[] = $property->readFrom($this->command);
        }

        $candidates = [...$candidates, ...$this->staged];

        return Option::fromValue(array_find($candidates, self::isA(?, $class)));
    }

    /**
     * Whether the candidate is an object of the class.
     */
    private static function isA(mixed $candidate, string $class): bool
    {
        return $candidate instanceof $class;
    }
}
