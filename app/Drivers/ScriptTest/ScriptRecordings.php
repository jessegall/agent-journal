<?php

declare(strict_types=1);

namespace App\Drivers\ScriptTest;

use App\Drivers\Contracts\DriverAdapterRegistry;
use App\Drivers\Hooks\Dtos\HookPayload;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Scripts\Data\ScriptScenario;
use App\Scripts\Data\ScriptScenarioStep;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Place;

final readonly class ScriptRecordings
{
    public function __construct(private Files $files, private DriverAdapterRegistry $adapters) {}

    /** @return array<string, list<string>> */
    public function names(): array
    {
        $names = [];

        foreach ($this->adapters->all() as $adapter) {
            $protocol = $adapter::hookProtocol();
            $names[$protocol] = array_keys($this->recordingsOf($protocol));
        }

        return $names;
    }

    public function pin(ScriptScenario $scenario): ScriptScenario
    {
        if (! $this->adapters->supports($scenario->protocol)) {
            throw ProfileDraftRefused::invalidScenario();
        }

        $recordings = $this->recordingsOf($scenario->protocol);
        $steps = array_map(fn (ScriptScenarioStep $step) => $this->pinStep($step, $recordings), $scenario->steps);

        return new ScriptScenario($scenario->protocol, $steps);
    }

    /** @param array<string, array<string, mixed>> $recordings */
    private function pinStep(ScriptScenarioStep $step, array $recordings): ScriptScenarioStep
    {
        if (str_starts_with($step->trigger, 'EVENT ')) {
            return $step;
        }

        $recorded = $recordings[$step->trigger] ?? throw ProfileDraftRefused::invalidScenario();
        $overrides = array_intersect_key($step->payloadFields(), array_flip(['prompt', 'last_assistant_message']));
        $payload = array_replace($recorded, $overrides);
        HookPayload::validate($payload);

        return $step->withPayloadFields($payload);
    }

    /** @return array<string, array<string, mixed>> */
    private function recordingsOf(string $protocol): array
    {
        $path = FilePath::in(Place::Project, "app/Drivers/ScriptTest/recordings/{$protocol}.json");

        return $this->files->readJson($path);
    }
}
