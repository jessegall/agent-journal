<?php

declare(strict_types=1);

namespace App\Http\Actions;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\CommandInput;
use App\Engine\Reflection\ReflectedParameter;
use App\Mcp\ToolCommandInput;
use Illuminate\Http\Request;
use Override;
use PhpOption\Option;
use Spatie\LaravelData\Data;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * What a page's action sends for its command: the record its address names, and the values of its form.
 */
final readonly class PageCommandInput implements CommandInput
{
    public function __construct(private Request $request) {}

    /**
     * The record for the command's target, which is a choice of the form or the one the address names, the value an Option
     * takes, or the id of another record the action names.
     */
    #[Override]
    public function valueFor(ReflectedParameter $parameter): mixed
    {
        if ($parameter->typeAssignableTo(Option::class)->isDefined()) {
            return $this->request->string($parameter->name())->toString();
        }

        if (! $parameter->hasAttribute(Target::class)) {
            return $this->sentIdOf($parameter);
        }

        $chosen = $this->request->string(ToolCommandInput::argumentOf($parameter->name()))->toString();

        return Option::fromValue($chosen, '')->getOrCall($this->addressedId(...));
    }

    /**
     * The id of another record the action names by the value of that name, such as storage for storageId; an action that
     * names none is not found.
     */
    private function sentIdOf(ReflectedParameter $parameter): string
    {
        $name = ToolCommandInput::argumentOf($parameter->name());
        $sent = $this->request->string($name)->toString();

        return Option::fromValue($sent, '')->getOrThrow(new NotFoundHttpException());
    }

    /**
     * The id of the record the address names.
     */
    private function addressedId(): string
    {
        return $this->request->route('target') ?? throw new NotFoundHttpException();
    }

    /**
     * The Data made from the form. Laravel makes null of a field left empty, which is an empty text here: the Data says
     * itself whether a text may be empty.
     */
    #[Override]
    public function dataOf(string $class): Data
    {
        $values = array_map(self::sentValueOf(...), $this->request->all());

        return $class::validateAndCreate($values);
    }

    /**
     * The value as the form sent it: an empty text for a field left empty.
     */
    private static function sentValueOf(mixed $value): mixed
    {
        if ($value === null) {
            return '';
        }

        return $value;
    }
}
