<?php

declare(strict_types=1);

namespace App\Http\Actions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use App\Http\Requests\OptionalInput;
use Illuminate\Http\Request;
use PhpOption\Option;
use Spatie\LaravelData\Data;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Builds the command a page's action runs from its request: the signed-in actor, the record the address names, and
 * the command's Data filled and checked from the request's values.
 */
final readonly class ReaderCommandBuilder
{
    /**
     * The command, each constructor value taken from where it belongs; a command whose shape no action fills is not
     * found.
     *
     * @param  class-string<Command>  $command
     * @return Command
     */
    public function build(string $command, Actor $actor, Request $request): Command
    {
        $parameters = Reflector::of($command)->constructor()->map(self::parametersOf(...))->getOrElse([]);
        $values = [];

        foreach ($parameters as $parameter) {
            $values[] = $this->valueFor($parameter, $actor, $request);
        }

        return new $command(...$values);
    }

    /**
     * The value of one constructor parameter: the actor, the record, an id the request may send, or the Data it fills.
     */
    private function valueFor(ReflectedParameter $parameter, Actor $actor, Request $request): mixed
    {
        if ($parameter->hasAttribute(AuthenticatedActor::class)) {
            return $actor->getKey();
        }

        if ($parameter->hasAttribute(Target::class)) {
            return $request->route('target') ?? throw new NotFoundHttpException();
        }

        if ($parameter->typeAssignableTo(Option::class)->isDefined()) {
            return OptionalInput::stringOf($request, $parameter->name());
        }

        $data = $parameter->typeAssignableTo(Data::class)->getOrThrow(new NotFoundHttpException());

        return $data::validateAndCreate($request->all());
    }

    /**
     * The parameters of a constructor.
     *
     * @return list<ReflectedParameter>
     */
    private static function parametersOf(ReflectedMethod $constructor): array
    {
        return $constructor->parameters();
    }
}
