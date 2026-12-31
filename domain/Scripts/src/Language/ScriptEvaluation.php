<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use App\Engine\States\ContextLine;
use App\Engine\States\StateResponse;
use Domain\Scripts\Attributes\WithReplies;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Commands\OpenScriptPage\OpenScriptPageCommand;
use Domain\Scripts\Contracts\ScriptPage;
use Domain\Scripts\Contracts\ScriptRecipient;
use Domain\Scripts\Contracts\ScriptRun;
use Domain\Scripts\Data\OpenScriptPageData;
use Domain\Scripts\Data\ScriptDeliveryData;
use Domain\Scripts\Exceptions\ScriptValidatorBroken;
use Domain\Scripts\Jobs\RunScriptDispatch;
use Domain\Scripts\Jobs\SendScriptText;
use Domain\Scripts\Language\Grammar\Nodes\ArgumentNode;
use Generator;
use Illuminate\Validation\ValidationException;
use Override;
use Spatie\LaravelData\Exceptions\CannotCreateData;

/**
 * What a script reads while it runs, and what its statements give: lines, refusals and commands.
 *
 * @phpstan-type ScriptOutput ContextLine|StateResponse|RunScriptDispatch|SendScriptText|OpenScriptPageCommand
 */
final class ScriptEvaluation implements ScriptRun
{
    /**
     * The first part of a full name a script writes as a value, such as Journal.Tasks.Enums.Status.Open.
     */
    private const string FULL_NAME_START = 'Journal';

    /**
     * The names each running block gave a value, the innermost block last.
     *
     * @var list<array<string, mixed>>
     */
    private array $frames = [[]];

    /**
     * @param  array<string, mixed>  $objects
     * @param  Option<ScriptRecipient>  $recipient  the type of actor the run is for; none in a test
     * @param  ScriptNameResolver  $names  the names the script knows, its commands among them
     * @param  ScriptDeliveryData  $scriptDelivery  whether the actor reads the run's text in its reply, or later
     * @param  array<string, mixed>  $storeStarts  the first value of each store, by the name the script calls it
     */
    public function __construct(
        #[KeyedByName('the name the script calls an object')]
        private readonly array $objects,
        public readonly ScriptNameResolver $names,
        public readonly ScriptDeliveryData $scriptDelivery,
        #[KeyedByName('the name the script calls a store')]
        private readonly array $storeStarts,
        public readonly Option $recipient = new None(),
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function valueAt(array $path): mixed
    {
        if ($path[0] === self::FULL_NAME_START) {
            return $this->names->valueOfName(implode('.', $path))->getOrThrow(ScriptValidatorBroken::withoutName());
        }

        $value = $this->holderOf($path[0]);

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
            return Option::plainValueOf($holder->{$name});
        }

        return null;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delivery(): ScriptDeliveryData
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
    public function send(string $text): ContextLine|SendScriptText
    {
        foreach ($this->recipient->filterNot($this->readsHere(...)) as $recipient) {
            $actorId = (string) $this->valueAt(['actor', 'id']);

            return new SendScriptText($recipient::class, $actorId, $this->scriptDelivery, $text);
        }

        return $this->lineOf($text);
    }

    /**
     * Whether the recipient reads the run's text in the answer to its own hook call.
     */
    private function readsHere(ScriptRecipient $recipient): bool
    {
        return $this->scriptDelivery->isReadInReply && Reflector::of($recipient)->hasAttribute(WithReplies::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function commandOf(string $name, array $values): RunScriptDispatch|ContextLine
    {
        $registered = $this->names->commandOf($name);

        if ($registered->isEmpty()) {
            return new ContextLine($this->names->commandProblemWith($name));
        }

        try {
            return $this->commandWith($registered->get(), $values);
        } catch (DomainRefusal|ValidationException|CannotCreateData $failure) {
            return new ContextLine(__('scripts.prompts.command_failed', [
                'name' => $name,
                'reason' => $failure->getMessage(),
            ]));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pageOf(string $name, mixed $value): array
    {
        $registered = $this->names->pageOf($name);

        if ($registered->isEmpty()) {
            return [new ContextLine($this->names->pageProblemWith($name))];
        }

        return $this->addressOf($registered->get()->page, $value)->map(self::openingsOf(...))->getOrElse([]);
    }

    /**
     * The address of the page for the value, when the actor the run is for may see it.
     *
     * @param  ScriptPage  $page
     * @param  mixed  $value
     * @return Option<string>
     */
    private function addressOf(ScriptPage $page, mixed $value): Option
    {
        $valuesClass = WordOf::of($page)->values;
        $input = $valuesClass::from(self::firstValueOf($valuesClass, $value));

        return $page->addressFor($input);
    }

    /**
     * The command that opens the address on the page the actor has open, as the list the line gives.
     *
     * @param  string  $address
     * @return list<OpenScriptPageCommand>
     */
    private static function openingsOf(string $address): array
    {
        return [new OpenScriptPageCommand(OpenScriptPageData::new($address))];
    }

    /**
     * The command with the values, one value without a name given to the only value it takes.
     *
     * @param  RegisteredDispatch  $registered
     * @param  array<string, mixed>  $values
     * @return RunScriptDispatch
     */
    private function commandWith(RegisteredDispatch $registered, array $values): RunScriptDispatch
    {
        $valuesClass = WordOf::of($registered->command)->values;
        $named = self::namedValues($valuesClass, $values);
        $input = $valuesClass::from($named);

        return new RunScriptDispatch($registered->command::class, $input);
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
        if (! array_key_exists(ArgumentNode::UNNAMED, $values)) {
            return $values;
        }

        return self::firstValueOf($valuesClass, $values[ArgumentNode::UNNAMED]);
    }

    /**
     * The value under the name of the first value of the values class.
     *
     * @param  class-string  $valuesClass
     * @param  mixed  $value
     * @return array<string, mixed>
     */
    private static function firstValueOf(string $valuesClass, mixed $value): array
    {
        $first = Reflector::of($valuesClass)->properties()[0]->name();

        return [$first => $value];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function runBlock(array $statements, array $names): Generator
    {
        $this->frames[] = $names;

        try {
            foreach ($statements as $statement) {
                yield from $statement->run($this);
            }
        } finally {
            array_pop($this->frames);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function defineName(string $name, mixed $value): void
    {
        $last = count($this->frames) - 1;

        $this->frames[$last][$name] = $value;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function itemsOf(mixed $list): array
    {
        if (! is_iterable($list)) {
            return [];
        }

        return array_values([...$list]);
    }

    /**
     * What holds the first name of a path: the innermost block that gave it a value, or the objects of the run.
     *
     * @param  string  $name
     * @return array<string, mixed>
     */
    private function holderOf(string $name): array
    {
        $frames = array_reverse($this->frames);
        $frame = array_find($frames, array_key_exists($name, ?));

        return $frame ?? $this->objects;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function setStore(string $name, mixed $value): void
    {
        $this->frames[0][$name] = $value;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function clearStore(string $name): void
    {
        $this->frames[0][$name] = $this->storeStarts[$name] ?? null;
    }
}
