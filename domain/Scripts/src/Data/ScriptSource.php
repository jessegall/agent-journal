<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Deprecated\Bus\Support\Validation\ValidationOnRead;
use App\Deprecated\Data\Attributes\Rules\MaxByteCount;
use Domain\Scripts\Exceptions\ScriptInputRefused;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript, ValidationOnRead]
final class ScriptSource extends Data
{
    public const int BYTE_LIMIT = 262144;

    public const int COMMAND_LIMIT = 64;

    /**
     * @param  list<NamedCommand>  $commands
     */
    public function __construct(
        #[MaxByteCount(self::BYTE_LIMIT)]
        public readonly string $text,
        #[Max(self::COMMAND_LIMIT)]
        public readonly array $commands = [],
    ) {}

    public static function none(): self
    {
        return new self('');
    }

    /**
     * @param  array<string, mixed>  $commands
     */
    public static function fromDefinitions(string $text, array $commands): self
    {
        $definitions = [];

        foreach ($commands as $key => $definition) {
            $definitions[$key] = NamedCommand::fromDefinition((string) $key, $definition);
        }

        ksort($definitions);

        return new self($text, array_values($definitions));
    }

    /**
     * @return array<string, NamedCommand>
     */
    public function definitions(): array
    {
        return array_column($this->commands, null, 'key');
    }

    public function isEmpty(): bool
    {
        return $this->text === '' && $this->commands === [];
    }

    public function appending(self $template): self
    {
        $commands = $this->definitions();

        foreach ($template->commands as $command) {
            if ($this->hasConflictingCommand($commands, $command)) {
                throw ScriptInputRefused::templateCommandConflict($command->key);
            }

            $commands[$command->key] = $command;
        }

        $separator = $this->text === '' || $template->text === '' ? '' : "\n\n";

        return new self($this->text.$separator.$template->text, array_values($commands));
    }

    public function withText(string $text): self
    {
        return new self($text, $this->commands);
    }

    public function digest(): string
    {
        return hash('sha256', $this->text);
    }

    /** @param  array<array-key, mixed>  $commands */
    private function hasConflictingCommand(array $commands, NamedCommand $command): bool
    {
        return isset($commands[$command->key]) && $commands[$command->key]->toArray() !== $command->toArray();
    }
}
