<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\CommandBuilder;
use App\Engine\Bus\Contracts\CommandInput;
use App\Engine\Domains\DomainModel;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Exceptions\RecordOfAnotherType;
use App\Engine\Records\RecordReference;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use Closure;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Override;
use Spatie\LaravelData\Data;

/**
 * What an agent sends for a command: the arguments of the tool, an id under the name of its record.
 */
final readonly class ToolCommandInput implements CommandInput
{
    public function __construct(private Request $request, private RecordTypeRegistry $types) {}

    /**
     * The argument the parameter is filled from, with the id of each actor and record it names.
     */
    #[Override]
    public function valueFor(ReflectedParameter $parameter): mixed
    {
        $argument = CommandBuilder::argumentOf($parameter->name());
        $value = $this->request->all()[$argument] ?? null;

        foreach ($this->idReaderOf($parameter, $argument) as $idOf) {
            return self::idsIn($value, $idOf);
        }

        return $value;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dataOf(string $class): Data
    {
        return $class::from($this->request);
    }

    /**
     * The arguments with each record or actor id resolved as the command takes it.
     *
     * @param  class-string  $command
     * @return array<string, mixed>
     */
    public function resolvedArguments(string $command): array
    {
        $parameters = Reflector::of($command)->constructor()
            ->map(static fn (ReflectedMethod $constructor): array => $constructor->parameters())
            ->getOrElse([]);

        $arguments = $this->request->all();

        foreach ($parameters as $parameter) {
            $argument = CommandBuilder::argumentOf($parameter->name());

            if (! array_key_exists($argument, $arguments) || $this->idReaderOf($parameter, $argument)->isEmpty()) {
                continue;
            }

            $arguments[$argument] = $this->valueFor($parameter);
        }

        return $arguments;
    }

    /**
     * What gives the id for a name of the actor or the record the parameter stands for; none for any other value.
     *
     * @param  ReflectedParameter  $parameter
     * @param  string  $argument
     * @return Option<Closure(string|int): string>
     */
    private function idReaderOf(ReflectedParameter $parameter, string $argument): Option
    {
        if (Target::isActorAt($parameter)) {
            return Some::create($this->types->actorIdOf(...));
        }

        $class = Child::classOf($parameter)->orElse($this->recordClassOf($parameter, $argument));

        return $class->map(fn (string $class): Closure => $this->recordIdOf($class, ?));
    }

    /**
     * The id of the record of the class the agent named; refused when it names a record of another type.
     *
     * @param  class-string<DomainModel>  $class
     * @param  string|int  $given
     * @return string
     */
    private function recordIdOf(string $class, string|int $given): string
    {
        foreach (RecordReference::findInText((string) $given) as $reference) {
            $this->assertSameType($class, $reference, (string) $given);
        }

        return $this->types->idOf($class, $given);
    }

    /**
     * Refuses a reference to a record of another type than the class.
     *
     * @param  class-string<DomainModel>  $class
     * @param  RecordReference  $reference
     * @param  string  $given
     */
    private function assertSameType(string $class, RecordReference $reference, string $given): void
    {
        foreach ($this->types->findClassOf($reference->type) as $named) {
            if (! is_a($named, $class, true) && ! is_a($class, $named, true)) {
                throw RecordOfAnotherType::for(new $class()->getMorphClass(), $given);
            }
        }
    }

    /**
     * The class of the record the parameter names: the one of its target, or else of the record type it is named after, as
     * a record's id of another domain; none for any other value.
     *
     * @param  ReflectedParameter  $parameter
     * @param  string  $argument
     * @return Option<class-string<RootModel>>
     */
    private function recordClassOf(ReflectedParameter $parameter, string $argument): Option
    {
        if ($argument === $parameter->name()) {
            return None::create();
        }

        return Target::recordClassOf($parameter)->orElse($this->types->findClassOf(Str::singular($argument)));
    }

    /**
     * The id of what the agent named, or of each in a list; a value that is no text or number stays as it was sent.
     *
     * @param  mixed  $given
     * @param  Closure(string|int): string  $idOf
     * @return mixed
     */
    private static function idsIn(mixed $given, Closure $idOf): mixed
    {
        if (is_array($given)) {
            return array_map(self::idsIn(?, $idOf), $given);
        }

        if (! is_string($given) && ! is_int($given)) {
            return $given;
        }

        return $idOf($given);
    }
}
