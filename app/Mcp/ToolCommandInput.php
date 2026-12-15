<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Bus\CommandBuilder;
use App\Engine\Bus\Contracts\CommandInput;
use App\Engine\Reflection\ReflectedParameter;
use Laravel\Mcp\Request;
use Override;
use Spatie\LaravelData\Data;

/**
 * What an agent sends for a command: the arguments of the tool, an id under the name of its record.
 */
final readonly class ToolCommandInput implements CommandInput
{
    public function __construct(private Request $request) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function valueFor(ReflectedParameter $parameter): mixed
    {
        $arguments = $this->request->all();

        return $arguments[CommandBuilder::argumentOf($parameter->name())] ?? null;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dataOf(string $class): Data
    {
        return $class::from($this->request);
    }
}
