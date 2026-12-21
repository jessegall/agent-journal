<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * An agent's new name.
 */
final class UpdateAgentData extends CommandData
{
    /**
     * @param  string|Optional  $name
     * @param  string|Optional  $model
     * @param  string|Optional  $effort
     * @param  int|Optional  $compactPercent  how full the context gets before it is compacted; 0 leaves it to the driver
     */
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string|Optional $name = new Optional(),
        #[Max(64)]
        public readonly string|Optional $model = new Optional(),
        #[Max(16)]
        public readonly string|Optional $effort = new Optional(),
        #[Between(0, 95)]
        public readonly int|Optional $compactPercent = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string|Optional $name = new Optional(),
        string|Optional $model = new Optional(),
        string|Optional $effort = new Optional(),
        int|Optional $compactPercent = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
