<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Deprecated\Shell\Enums\ShellAccess;
use Domain\Scripts\Contracts\InstructionRefusalValidator;
use Domain\Scripts\Enums\CommandFolder;
use Domain\Scripts\Enums\ScriptOperandType;
use Domain\Scripts\Exceptions\ScriptInputRefused;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class NamedCommand extends ScriptOperand
{
    /**
     * @param  list<string>  $arguments
     * @param  list<ShellAccess>  $effects  never empty: the parser refuses a command without effects
     */
    public function __construct(
        public readonly string $key,
        public readonly string $executable,
        public readonly array $arguments,
        public readonly CommandFolder $folder,
        public readonly array $effects,
        public readonly int $timeoutSeconds,
    ) {
        $this->type = ScriptOperandType::Command;
    }

    public static function fromDefinition(string $key, mixed $definition): self
    {
        if (self::hasMalformedDefinition($key, $definition)) {
            throw ScriptInputRefused::invalidCommand($key);
        }

        return self::checkedDefinition($key, $definition);
    }

    private static function isArgument(mixed $argument): bool
    {
        return is_string($argument) && strlen($argument) <= 4096 && ! str_contains($argument, "\0");
    }

    private static function effectOf(string $key, mixed $effect): ShellAccess
    {
        if (! self::isEffectText($effect)) {
            throw ScriptInputRefused::invalidCommand($key);
        }

        return ShellAccess::tryFrom($effect) ?? throw ScriptInputRefused::invalidCommand($key);
    }

    /**
     * How the command reads in a flowchart: by its key.
     */
    public function label(): string
    {
        return $this->key;
    }

    public function refusalFor(
        InstructionRefusalValidator $refusals,
        string $keyword,
    ): string|null {
        return $refusals->ofHostAction('profile.command:'.$this->key, $this->effects);
    }

    private static function hasNonArgument(mixed $arguments): bool
    {
        return array_any($arguments, fn (mixed $argument) => ! self::isArgument($argument));
    }

    /** @param array<array-key, mixed> $definition */
    private static function checkedDefinition(string $key, array $definition): self
    {
        $executable = $definition['executable'] ?? null;
        $arguments = $definition['arguments'] ?? null;
        $folder = $definition['directory'] ?? null;
        $effects = $definition['effects'] ?? null;
        $timeout = $definition['timeout_seconds'] ?? null;

        if (self::hasInvalidFields($executable, $arguments, $folder, $effects, $timeout)) {
            throw ScriptInputRefused::invalidCommand($key);
        }

        $commandEffects = array_map(fn (mixed $effect) => self::effectOf($key, $effect), $effects);

        return new self(
            $key,
            $executable,
            $arguments,
            CommandFolder::Workspace,
            $commandEffects,
            $timeout,
        );
    }

    /** @phpstan-assert-if-true string $effect */
    private static function isEffectText(mixed $effect): bool
    {
        return is_string($effect);
    }

    /** @phpstan-assert-if-false =array<array-key, mixed> $definition */
    private static function hasMalformedDefinition(string $key, mixed $definition): bool
    {
        return preg_match('/^[a-z][a-z0-9.-]{0,63}$/D', $key) !== 1 || ! is_array($definition)
            || count($definition) !== 5;
    }

    /**
     * @phpstan-assert-if-false =string $executable
     * @phpstan-assert-if-false =list<string> $arguments
     * @phpstan-assert-if-false =non-empty-list<mixed> $effects
     * @phpstan-assert-if-false =int $timeout
     */
    private static function hasInvalidFields(
        mixed $executable,
        mixed $arguments,
        mixed $folder,
        mixed $effects,
        mixed $timeout,
    ): bool {
        return ! is_string($executable) || ! str_starts_with($executable, '/') || str_contains($executable, "\0")
            || ! is_array($arguments) || ! array_is_list($arguments) || count($arguments) > 128
            || self::hasNonArgument($arguments)
            || $folder !== CommandFolder::Workspace->value
            || ! is_array($effects) || ! array_is_list($effects) || $effects === []
            || ! is_int($timeout) || $timeout < 1 || $timeout > 3600;
    }
}
