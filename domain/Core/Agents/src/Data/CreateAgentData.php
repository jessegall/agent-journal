<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Casts\DriverKeyCast;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Projects\Enums\FolderMode;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Optional;

/**
 * What a new agent is made with.
 */
final class CreateAgentData extends JournalData
{
    /**
     * @param  class-string<Driver>  $driver
     */
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string|Optional $name,
        #[Max(64)]
        #[WithCast(DriverKeyCast::class)]
        public readonly string $driver,
        #[Max(64)]
        public readonly string $model,
        #[Max(16)]
        public readonly string $effort,
        public readonly FolderMode $folderMode = FolderMode::ProjectFolder,
    ) {}
}
