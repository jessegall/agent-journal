<?php

declare(strict_types=1);

namespace App\Http\Actions;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\CommandBuilder;
use App\Engine\Bus\Contracts\CommandInput;
use App\Engine\Data\Attributes\ForgetsNulls;
use App\Engine\Data\Validation\DataValidator;
use App\Engine\Domains\Contracts\WrittenText;
use App\Engine\Options\Option;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\ReflectedParameter;
use Illuminate\Http\Request;
use Override;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Data;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * What a page's action sends for its command: the record its address names, and the values of its form.
 */
final readonly class PageCommandInput implements CommandInput
{
    public function __construct(
        private Request $request,
        private DataValidator $validator,
        private ReflectorFactory $reflectors,
    ) {}

    /**
     * The record for the command's target, which is a choice of the form or the one the address names; the value an
     * Option takes; for any other value what the form or the address sent for it, or nothing, so the command's default
     * applies.
     */
    #[Override]
    public function valueFor(ReflectedParameter $parameter): mixed
    {
        if ($parameter->typeAssignableTo(Option::class)->isDefined()) {
            return $this->sentText($this->sentNameOf($parameter->name()));
        }

        if ($this->isSentBoolean($parameter)) {
            return $this->request->boolean($parameter->name());
        }

        if ($this->isSentNumber($parameter)) {
            return $this->request->integer($parameter->name());
        }

        $name = CommandBuilder::argumentOf($parameter->name());

        if (! $parameter->hasAttribute(Target::class)) {
            return $this->sentAs($parameter->name(), $name);
        }

        return $this->targetFor($parameter, $name);
    }

    /**
     * The value sent under the parameter's own name, such as projectId, or else under the short one, such as project.
     */
    private function sentAs(string $ownName, string $shortName): mixed
    {
        $sent = $this->request->all();

        return $sent[$ownName] ?? $sent[$shortName] ?? null;
    }

    /**
     * The name a form sent the parameter under: its own, such as previousId, or else the short one, such as previous.
     */
    private function sentNameOf(string $ownName): string
    {
        if ($this->request->has($ownName)) {
            return $ownName;
        }

        return CommandBuilder::argumentOf($ownName);
    }

    /**
     * What the form sent under the name as a text, blank for nothing; a list stays one, which the command refuses.
     *
     * @param  string  $name
     * @return string|list<mixed>
     */
    private function sentText(string $name): string|array
    {
        $sent = $this->request->input($name);

        return $this->valuesOrText($sent, $name);
    }

    /**
     * Whether the form sent a yes or no for the parameter; a list is none, and the command refuses it.
     */
    private function isSentBoolean(ReflectedParameter $parameter): bool
    {
        $isFilled = $this->request->filled($parameter->name());

        return $parameter->isBoolean() && $isFilled && is_scalar($this->request->input($parameter->name()));
    }

    /**
     * Whether the form or the address sent a whole number for the parameter; an address holds it as text.
     */
    private function isSentNumber(ReflectedParameter $parameter): bool
    {
        return $parameter->isInteger() && is_numeric($this->request->input($parameter->name()));
    }

    /**
     * The id of the record the form chose or the address names, in a list when the parameter takes several.
     *
     * @param  ReflectedParameter  $parameter
     * @param  string  $name
     * @return string|list<mixed>
     */
    private function targetFor(ReflectedParameter $parameter, string $name): string|array
    {
        $recordId = Option::fromValue($this->sentText($name))->getOrCall($this->addressedId(...));

        if ($parameter->isArray() && is_string($recordId)) {
            return [$recordId];
        }

        return $recordId;
    }

    /**
     * The id of the record the address names.
     */
    private function addressedId(): string
    {
        return $this->request->route('target') ?? throw new NotFoundHttpException();
    }

    /**
     * The Data made from the form, checked once. Laravel makes null of a field left empty, which is left out here, but in
     * a group that forgets one by it: the Data says itself what a value it was not given holds.
     */
    #[Override]
    public function dataOf(string $class): Data
    {
        $values = self::sentValuesOf([...$this->request->all(), ...$this->emptiedTextsOf($class)]);

        return $this->validator->create($class, [...$values, ...$this->groupsWithNullsOf($class)]);
    }

    /**
     * The texts the form sent empty that the Data lets be empty, each marked Present, so emptying one is a change.
     *
     * @param  class-string<Data>  $class
     * @return array<string, string>
     */
    private function emptiedTextsOf(string $class): array
    {
        $sent = $this->request->all();
        $emptied = [];

        foreach ($this->reflectors->make($class)->properties() as $property) {
            $isEmptied = array_key_exists($property->name(), $sent) && $sent[$property->name()] === null;

            if ($isEmptied && $property->hasAttribute(Present::class)) {
                $emptied[$property->name()] = WrittenText::EMPTY_TEXT;
            }
        }

        return $emptied;
    }

    /**
     * The groups of the form in which null takes a field away, as the form sent them.
     *
     * @param  class-string<Data>  $class
     * @return array<string, array<array-key, mixed>>
     */
    private function groupsWithNullsOf(string $class): array
    {
        $sent = array_filter($this->request->all(), is_array(...));
        $groups = [];

        foreach ($this->reflectors->make($class)->properties() as $property) {
            if (! $property->hasAttribute(ForgetsNulls::class)) {
                continue;
            }

            foreach (Option::given($sent[$property->name()] ?? null) as $group) {
                $groups[$property->name()] = $group;
            }
        }

        return $groups;
    }

    /**
     * The values as the form sent them, a field left empty left out, also inside a list.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    private static function sentValuesOf(array $values): array
    {
        $given = array_filter($values, self::isGiven(...));
        $sent = array_map(self::sentValueOf(...), $given);

        if (array_is_list($values)) {
            return array_values($sent);
        }

        return $sent;
    }

    /**
     * The value as the form sent it, the fields left empty inside a list left out.
     */
    private static function sentValueOf(mixed $value): mixed
    {
        if (is_array($value)) {
            return self::sentValuesOf($value);
        }

        return $value;
    }

    /**
     * Whether the form gave the field a value.
     */
    private static function isGiven(mixed $value): bool
    {
        return $value !== null;
    }

    /**
     * The sent list, or the input as text.
     *
     * @param  mixed  $sent
     * @param  string  $name
     * @return list<mixed>|string
     */
    private function valuesOrText(mixed $sent, string $name): array|string
    {
        if (is_array($sent)) {
            return array_values($sent);
        }

        return $this->request->string($name)->toString();
    }
}
