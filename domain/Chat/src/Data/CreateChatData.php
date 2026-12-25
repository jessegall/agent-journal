<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\CommandData;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * What a new chat is: its name, the model and effort its agent runs on, and the folder it works in on a project.
 */
final class CreateChatData extends CommandData
{
    /**
     * @param  string  $label
     * @param  string  $model
     * @param  string  $effort
     * @param  Option<string>  $folder  the folder of the project its agent works in, by its value; none for the usual one
     * @param  class-string<Driver>|Optional  $driver  the driver the agent runs on; the account's chat driver when left out
     * @param  bool  $isRepositoryOpened  whether the agents may use the repository of the project
     */
    public function __construct(
        #[Max(120)]
        public readonly string $label,
        #[Max(64)]
        public readonly string $model,
        #[Max(16)]
        public readonly string $effort,
        public readonly Option $folder,
        public readonly string|Optional $driver = new Optional(),
        public readonly bool $isRepositoryOpened = true,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $label
     * @param  string  $model
     * @param  string  $effort
     * @param  string|Option<string>|null  $folder
     * @param  class-string<Driver>|Optional  $driver
     * @param  bool  $isRepositoryOpened
     * @return static
     */
    public static function new(
        string $label,
        string $model,
        string $effort,
        string|Option|null $folder = null,
        string|Optional $driver = new Optional(),
        bool $isRepositoryOpened = true,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
