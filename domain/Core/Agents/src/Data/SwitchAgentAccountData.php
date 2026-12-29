<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The model and effort an agent goes on with, by the names its new account's driver gives them.
 */
final class SwitchAgentAccountData extends CommandData
{
    /**
     * @param  string  $model
     * @param  string  $effort
     * @param  bool  $isHandover  whether the agent moves to the journal's own driver of the account, as when the place it
     *                            worked in, such as a terminal, is closed for good
     * @param  bool  $isAutomatic  whether the journal moves the agent, as its account had no usage left
     */
    public function __construct(
        #[Max(64)]
        public readonly string $model,
        #[Max(16)]
        public readonly string $effort,
        public readonly bool $isHandover = false,
        public readonly bool $isAutomatic = false,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string $model,
        string $effort,
        bool $isHandover = false,
        bool $isAutomatic = false,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
