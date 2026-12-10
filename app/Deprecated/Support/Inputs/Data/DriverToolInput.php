<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Inputs\Data;

use App\Agents\Exceptions\UnreadablePayload;
use Spatie\LaravelData\Data;

/**
 * The tool arguments a driver sent, kept whole so a rewrite changes only the command.
 *
 * @deprecated
 */
final class DriverToolInput extends Data
{
    /**
     * @param  array<string, mixed>  $arguments
     */
    public function __construct(public readonly array $arguments) {}

    /**
     * The first of the named arguments that holds text; a call with none of them is unreadable.
     */
    public function firstText(string ...$names): string
    {
        foreach ($names as $name) {
            if ($this->hasTextArgument($name)) {
                return $this->arguments[$name];
            }
        }

        throw UnreadablePayload::missing(implode(' or ', $names));
    }

    /**
     * The text argument of this name, or null when the call had none.
     */
    public function textArgument(string $name): string|null
    {
        $argument = $this->arguments[$name] ?? null;

        if ($this->isArgumentText($argument)) {
            return $argument;
        }

        return null;
    }

    /**
     * Every named argument that holds text, in the order named; a call that leaves them all out gives none.
     *
     * @return list<string>
     */
    public function presentTexts(string ...$names): array
    {
        $arguments = array_map($this->textArgument(...), $names);
        $texts = array_filter($arguments, is_string(...));

        return array_values($texts);
    }

    /**
     * Whether the call set the argument of this name to true; one left out or set to anything else is not.
     */
    public function isSet(string $name): bool
    {
        return ($this->arguments[$name] ?? null) === true;
    }

    public function hasArgument(string $name): bool
    {
        return array_key_exists($name, $this->arguments) && $this->arguments[$name] !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function withCommand(string $command): array
    {
        return array_replace($this->arguments, ['command' => $command]);
    }

    /** @phpstan-assert-if-true string $argument */
    private function isArgumentText(mixed $argument): bool
    {
        return is_string($argument);
    }

    private function hasTextArgument(string $name): bool
    {
        return is_string($this->arguments[$name] ?? null);
    }
}
