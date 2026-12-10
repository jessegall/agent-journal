<?php

declare(strict_types=1);

namespace Domain\Scripts\Drivers\ScriptTest;

use App\Deprecated\Drivers\Contracts\DriverAdapterRegistry;
use App\Deprecated\Drivers\Hooks\Dtos\HookPayload;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Domain\Scripts\Data\ScriptScenario;
use Domain\Scripts\Data\ScriptScenarioStep;
use Domain\Scripts\Exceptions\ScriptInputRefused;

/**
 * @deprecated
 */
final readonly class ScriptRecordingStore
{
    private const array EDITABLE = [
        'prompt' => true,
        'last_assistant_message' => true,
        'stop_hook_active' => true,
    ];

    public function __construct(private FileService $files, private DriverAdapterRegistry $adapters) {}

    /**
     * @return array<string, array<string, string>>
     */
    public function playInputs(): array
    {
        $inputs = [];

        foreach ($this->adapters->all() as $adapter) {
            $protocol = $adapter::hookProtocol();
            $inputs[$protocol] = array_map($this->editableInput(...), $this->recordingsOf($protocol));
        }

        return $inputs;
    }

    /**
     * @param  array<string, mixed>  $recorded
     */
    private function editableInput(array $recorded): string
    {
        $payload = array_intersect_key($recorded, self::EDITABLE);

        return json_encode((object) $payload, JSON_THROW_ON_ERROR);
    }

    public function pin(ScriptScenario $scenario): ScriptScenario
    {
        if (! $this->adapters->supports($scenario->protocol)) {
            throw ScriptInputRefused::invalidScenario();
        }

        $recordings = $this->recordingsOf($scenario->protocol);
        $steps = array_map(fn (ScriptScenarioStep $step) => $this->pinStep($step, $recordings), $scenario->steps);

        return $scenario->withSteps($steps);
    }

    /**
     * @param  array<string, array<string, mixed>>  $recordings
     */
    private function pinStep(ScriptScenarioStep $step, array $recordings): ScriptScenarioStep
    {
        if ($this->hasEventTrigger($step)) {
            return $step;
        }

        $recorded = $recordings[$step->trigger] ?? throw ScriptInputRefused::invalidScenario();
        $overrides = array_intersect_key($step->payloadFields(), self::EDITABLE);
        $payload = array_replace($recorded, $overrides);
        HookPayload::validate($payload);

        return $step->withPayloadFields($payload);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function recordingsOf(string $protocol): array
    {
        $path = FilePath::in(RootFolder::Project, "domain/Scripts/resources/recordings/{$protocol}.json");

        return $this->files->readJson($path);
    }

    private function hasEventTrigger(ScriptScenarioStep $step): bool
    {
        return str_starts_with($step->trigger, 'EVENT ');
    }
}
