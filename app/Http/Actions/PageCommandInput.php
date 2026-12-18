<?php

declare(strict_types=1);

namespace App\Http\Actions;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\CommandBuilder;
use App\Engine\Bus\Contracts\CommandInput;
use App\Engine\Data\Validation\DataValidator;
use App\Engine\Options\Option;
use App\Engine\Reflection\ReflectedParameter;
use Illuminate\Http\Request;
use Override;
use Spatie\LaravelData\Data;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * What a page's action sends for its command: the record its address names, and the values of its form.
 */
final readonly class PageCommandInput implements CommandInput
{
    public function __construct(private Request $request, private DataValidator $validator) {}

    /**
     * The record for the command's target, which is a choice of the form or the one the address names; the value an
     * Option takes; for any other value what the form sent under its name, or nothing, so the command's default applies.
     */
    #[Override]
    public function valueFor(ReflectedParameter $parameter): mixed
    {
        if ($parameter->typeAssignableTo(Option::class)->isDefined()) {
            return $this->request->string($parameter->name())->toString();
        }

        $name = CommandBuilder::argumentOf($parameter->name());

        if (! $parameter->hasAttribute(Target::class)) {
            return $this->request->all()[$name] ?? null;
        }

        return $this->targetFor($parameter, $name);
    }

    /**
     * The id of the record the form chose or the address names, in a list when the parameter takes several.
     *
     * @param  ReflectedParameter  $parameter
     * @param  string  $name
     * @return string|list<string>
     */
    private function targetFor(ReflectedParameter $parameter, string $name): string|array
    {
        $chosen = $this->request->string($name)->toString();
        $recordId = Option::fromValue($chosen, '')->getOrCall($this->addressedId(...));

        if ($parameter->isArray()) {
            return [
                $recordId,
            ];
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
     * The Data made from the form, checked once. Laravel makes null of a field left empty, which is an empty
     * text here: the Data says itself whether a text may be empty.
     */
    #[Override]
    public function dataOf(string $class): Data
    {
        $values = array_map(self::sentValueOf(...), $this->request->all());

        return $this->validator->create($class, $values);
    }

    /**
     * The value as the form sent it: an empty text for a field left empty, also inside a list.
     */
    private static function sentValueOf(mixed $value): mixed
    {
        if ($value === null) {
            return '';
        }

        if (is_array($value)) {
            return array_map(self::sentValueOf(...), $value);
        }

        return $value;
    }
}
