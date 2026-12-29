<?php

declare(strict_types=1);

namespace App\Engine\Machine\Commands\ApplyResources;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Machine\Events\ResourcesApplied;
use App\Engine\Machine\MachineShares;
use App\Engine\Options\Option;
use App\Engine\Settings\Events\SettingUpdated;
use App\Engine\Settings\Exceptions\SettingRefused;
use App\Engine\Settings\Models\SettingValue;
use App\Engine\Settings\SettingDeclarationRegistry;
use App\Engine\Settings\StoredSettingValues;
use App\Engine\Shell\ProcessQueue;
use Generator;

#[Handles(ApplyResourcesCommand::class)]
final readonly class ApplyResourcesHandler extends CommandHandler
{
    public function __construct(
        private SettingDeclarationRegistry $declarations,
        private StoredSettingValues $stored,
    ) {}

    /**
     * Stores each chosen value, and removes the one of what follows from the machine again. The switches are on by
     * default, so only one that is off is stored.
     */
    public function handle(ApplyResourcesCommand $command): Generator
    {
        $choices = [
            MachineShares::TOTAL => $command->dockerMegabytes,
            MachineShares::AGENT_MEMORY => $command->agentMegabytes,
            MachineShares::AGENTS_AT_ONCE => $command->agentsAtOnce,
            ProcessQueue::LIMIT => $command->commandsAtOnce,
            ProcessQueue::SHORT_LIMIT => $command->shortCommandsAtOnce,
            ProcessQueue::WAITS_FOR_MEMORY => Option::when(! $command->waitsForMemory, false),
            ProcessQueue::WAITS_FOR_PROCESSOR => Option::when(! $command->waitsForProcessor, false),
        ];

        foreach ($choices as $key => $chosen) {
            yield from $this->apply($key, $chosen);
        }

        yield new ResourcesApplied();
    }

    /**
     * Gives the setting the chosen value, or its calculated one again when it had another.
     *
     * @param  string  $key
     * @param  Option<int>|Option<bool>  $chosen
     * @return Generator<int, SettingUpdated>
     */
    private function apply(string $key, Option $chosen): Generator
    {
        $isStored = $this->stored->find($key)->isDefined();

        foreach ($chosen as $value) {
            $declaration = $this->declarations->find($key)->getOrThrow(SettingRefused::undeclared($key));

            SettingValue::store($declaration, $value);
        }

        $this->declarations->forget();

        if ($isStored && $chosen->isEmpty()) {
            SettingValue::reset($key);

            yield new SettingUpdated($key);
        }
    }
}
