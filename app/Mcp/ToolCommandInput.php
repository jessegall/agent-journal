<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\CommandBuilder;
use App\Engine\Bus\Contracts\CommandInput;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Reflection\ReflectedParameter;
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
     * The argument the parameter is filled from, with the id of each actor and record it names. A child is named under
     * the root of the same call.
     */
    #[Override]
    public function valueFor(ReflectedParameter $parameter): mixed
    {
        $argument = CommandBuilder::argumentOf($parameter->name());
        $value = $this->request->all()[$argument] ?? null;

        foreach ($this->idReaderOf($parameter, $argument) as $idOf) {
            return self::idsIn($value, $idOf);
        }

        foreach (Child::classOf($parameter) as $class) {
            return $this->childIdOf($class, $value);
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

        return $this->recordClassOf($parameter, $argument)->map(
            fn (string $class): Closure => $this->types->idOf($class, ?),
        );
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

    /**
     * The id of the child the agent named under the root of the call; a value that is no text or number, or that comes
     * without its root, stays as it was sent.
     *
     * @param  class-string<ChildModel>  $class
     * @param  mixed  $given
     * @return mixed
     */
    private function childIdOf(string $class, mixed $given): mixed
    {
        if (! is_string($given) && ! is_int($given)) {
            return $given;
        }

        $rootType = $class::rootType();
        $rootClass = $this->types->classOf($rootType);
        $rootName = $this->request->all()[$rootType] ?? null;
        $rootId = self::idsIn($rootName, $this->types->idOf($rootClass, ?));

        if (! is_string($rootId)) {
            return $given;
        }

        return $this->types->childIdOf($class, $rootId, $given);
    }
}
