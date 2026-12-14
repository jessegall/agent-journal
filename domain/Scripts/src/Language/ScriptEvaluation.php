<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Bus\Command;
use App\Engine\Reflection\Reflector;
use App\Engine\Scripting\Contracts\ScriptRecipient;
use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\RegisteredDispatch;
use App\Engine\Scripting\ScriptDelivery;
use App\Engine\States\ContextLine;
use App\Engine\States\StateResponse;
use Override;
use PhpOption\Option;
use Throwable;

/**
 * What a script reads while it runs, and what its statements give: lines, refusals and commands.
 *
 * @phpstan-type ScriptOutput ContextLine|StateResponse|Command
 */
final readonly class ScriptEvaluation implements ScriptRun
{
    /**
     * @param  array<string, mixed>  $objects
     * @param  Option<ScriptRecipient>  $recipient  the type of actor the run is for; none in a test
     * @param  ScriptNameResolver  $names  the names the script knows, its commands among them
     * @param  ScriptDelivery  $scriptDelivery  whether the actor reads the run's text in its reply, or later
     */
    public function __construct(
        private array $objects,
        public Option $recipient,
        public ScriptNameResolver $names,
        public ScriptDelivery $scriptDelivery,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function valueAt(array $path): mixed
    {
        $value = $this->objects;

        foreach ($path as $name) {
            $value = self::valueIn($value, $name);
        }

        return $value;
    }

    /**
     * The value of one name in an array or in an object's public properties; null when it holds none.
     */
    private static function valueIn(mixed $holder, string $name): mixed
    {
        if (is_array($holder)) {
            return $holder[$name] ?? null;
        }

        $hasProperty = is_object($holder) && Reflector::of($holder)->hasProperty($name);

        if ($hasProperty) {
            return $holder->{$name};
        }

        return null;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delivery(): ScriptDelivery
    {
        return $this->scriptDelivery;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function lineOf(string $text): ContextLine
    {
        return new ContextLine($text);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function send(string $text): ContextLine|Command
    {
        return $this->recipient->map(fn (ScriptRecipient $recipient): ContextLine|Command => $recipient->send($this, $text))
            ->getOrCall(fn (): ContextLine => $this->lineOf($text));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function commandOf(string $name, array $values): Command|ContextLine
    {
        $registered = $this->names->commandOf($name);

        if ($registered->isEmpty()) {
            return new ContextLine($this->names->commandProblemWith($name));
        }

        try {
            return $this->commandWith($registered->get(), $values);
        } catch (Throwable $failure) {
            return new ContextLine(__('scripts.language.evaluation.command_of.failure', [
                'name' => $name,
                'reason' => $failure->getMessage(),
            ]));
        }
    }

    /**
     * The command of the journal the values make, one value without a name given to the only value it takes.
     *
     * @param  RegisteredDispatch  $registered
     * @param  array<string, mixed>  $values
     * @return Command
     */
    private function commandWith(RegisteredDispatch $registered, array $values): Command
    {
        $valuesClass = $registered->command->values();
        $named = self::namedValues($valuesClass, $values);
        $input = $valuesClass::from($named);

        return $registered->command->commandFor($input);
    }

    /**
     * The values by the names of the values class: a value without a name goes to its first value.
     *
     * @param  class-string  $valuesClass
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private static function namedValues(string $valuesClass, array $values): array
    {
        if (! array_key_exists('', $values)) {
            return $values;
        }

        $first = Reflector::of($valuesClass)->properties()[0]->name();

        return [
            $first => $values[''],
        ];
    }
}
