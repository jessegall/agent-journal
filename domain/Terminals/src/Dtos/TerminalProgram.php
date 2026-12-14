<?php

declare(strict_types=1);

namespace Domain\Terminals\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;

/**
 * A program as the terminal's bundle lists it: the word that starts it, its name, and the models and efforts it offers with
 * the ones it starts with.
 */
final class TerminalProgram extends JournalDto
{
    /**
     * @param  string  $command
     * @param  string  $label
     * @param  list<string>  $models
     * @param  list<string>  $efforts
     * @param  string  $defaultModel
     * @param  string  $defaultEffort
     */
    public function __construct(
        public readonly string $command,
        public readonly string $label,
        public readonly array $models,
        public readonly array $efforts,
        public readonly string $defaultModel,
        public readonly string $defaultEffort,
    ) {}

    /**
     * The program of the provider; its first model and effort are the ones it starts with.
     */
    public static function fromProvider(AccountProvider $provider): self
    {
        $models = $provider->modelKeys();
        $efforts = $provider->effortKeys();

        return new self(
            $provider->key(),
            $provider->label(),
            $models,
            $efforts,
            $models[0],
            $efforts[0],
        );
    }
}
