<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\ForgetProject;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Jobs\DeleteCheckMemory;
use Domain\Plugins\Models\Plugin;
use Generator;

#[Handles(ForgetProjectCommand::class)]
final readonly class ForgetProjectHandler extends CommandHandler
{
    /**
     * Has each plugin that was ever on for the project forget it, and the memory of the checks deleted; one no plugin was
     * on for has nothing.
     *
     * @param  ForgetProjectCommand  $command
     * @return Generator<mixed, DeleteCheckMemory, mixed, null>
     */
    public function handle(ForgetProjectCommand $command): Generator
    {
        $plugins = Plugin::query()->chosenIn($command->projectId)->get();

        foreach ($plugins as $plugin) {
            $plugin->forgetProject($command->projectId);
        }

        if ($plugins->isNotEmpty()) {
            $pluginKeys = $plugins->map(static fn (Plugin $plugin): string => $plugin->key)->values()->all();

            yield new DeleteCheckMemory($command->projectId, $pluginKeys);
        }

        return null;
    }
}
