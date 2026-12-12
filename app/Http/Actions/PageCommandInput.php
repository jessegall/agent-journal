<?php

declare(strict_types=1);

namespace App\Http\Actions;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\CommandInput;
use App\Engine\Reflection\ReflectedParameter;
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
     * The record for the command's target, or the value an Option takes; a command that needs any other is not found, as
     * no action fills it.
     */
    #[Override]
    public function valueFor(ReflectedParameter $parameter): mixed
    {
        if ($parameter->typeAssignableTo(Option::class)->isDefined()) {
            return $this->request->string($parameter->name())->toString();
        }

        if (! $parameter->hasAttribute(Target::class)) {
            throw new NotFoundHttpException();
        }

        return $this->request->route('target') ?? throw new NotFoundHttpException();
    }

    #[Override]
    public function dataOf(string $class): Data
    {
        return $class::validateAndCreate($this->request->all());
    }
}
