<?php

declare(strict_types=1);

namespace App\Http\Requests\Services\Data;

use App\Docker\Data\ContainerUsage;
use App\Installation\Dtos\ServiceStatus;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One service on the Services page: its name and role, whether it runs, its state in one word (running, stopped,
 * unhealthy, missing, exited), its health, when it last started, how often Docker restarted it, and Docker's own line.
 */
#[TypeScript]
final class ServiceListItemData extends Data
{
    #[Computed]
    public string $name {
        get => $this->status->name;
    }

    #[Computed]
    public string|null $role {
        get => $this->status->role;
    }

    #[Computed]
    public string $health {
        get => $this->status->health;
    }

    #[Computed]
    public string|null $startedAt {
        get => $this->status->startedAt;
    }

    #[Computed]
    public int $restarts {
        get => $this->status->restarts;
    }

    public function __construct(
        #[Hidden]
        public readonly ServiceStatus $status,
        public readonly bool $isRunning,
        public readonly string $state,
        public readonly string|null $detail = null,
        public readonly Optional|ContainerUsage|null $usage = null,
    ) {}
}
