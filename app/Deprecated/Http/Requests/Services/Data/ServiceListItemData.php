<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Services\Data;

use App\Engine\Docker\Data\ContainerUsageData;
use App\Deprecated\Http\Requests\Services\Dtos\EngineUsageSnapshot;
use App\Deprecated\Installation\Dtos\InstallationService;
use App\Deprecated\Installation\Dtos\ServiceStatus;
use App\Deprecated\Installation\Enums\InstallationServiceType;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One service on the Services page: its name and role, whether it runs, its state in one word (running, stopped,
 * unhealthy, missing, exited), its health, when it last started, how often Docker restarted it, and Docker's own line.
 *
 * @deprecated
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
        public readonly Optional|ContainerUsageData|null $usage = null,
    ) {}

    public static function engineItem(InstallationService $service, EngineUsageSnapshot $usage): self
    {
        $isStep = $service->type === InstallationServiceType::Step;
        $state = $service->failure?->code->value ?? ($isStep ? 'done' : 'running');
        $running = $service->failure === null && ! $isStep;
        $measurement = $usage->usageOf($service->name);

        return self::from([
            'status' => $service->status,
            'isRunning' => $running,
            'state' => $state,
            'detail' => null,
            'usage' => $running ? $measurement : null,
        ]);
    }
}
