<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\CommandBuilder;
use App\Engine\Bus\Contracts\CommandInput;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordTypeRegistry;
use App\Engine\Reflection\ReflectedParameter;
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
     * The argument the parameter is filled from. A record that has a number is named by that number or by its id, also in a
     * list of them.
     */
    #[Override]
    public function valueFor(ReflectedParameter $parameter): mixed
    {
        $argument = CommandBuilder::argumentOf($parameter->name());
        $value = $this->request->all()[$argument] ?? null;

        foreach ($this->recordClassOf($parameter, $argument) as $class) {
            return $this->idsOf($class, $value);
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
     * The id of the record the agent named, or of each in a list; a value that is no text or number stays as it was sent.
     *
     * @param  class-string<RootModel>  $class
     * @param  mixed  $given
     * @return mixed
     */
    private function idsOf(string $class, mixed $given): mixed
    {
        if (is_array($given)) {
            return array_map(fn (mixed $one): mixed => $this->idsOf($class, $one), $given);
        }

        if (! is_string($given) && ! is_int($given)) {
            return $given;
        }

        return $this->types->idOf($class, $given);
    }
}
