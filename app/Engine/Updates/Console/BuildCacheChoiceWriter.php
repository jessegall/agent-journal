<?php

declare(strict_types=1);

namespace App\Engine\Updates\Console;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Updates\UpdateFolder;
use Illuminate\Console\Command;
use Override;

/**
 * Stores the choice the installer's last screen made, keep or clear the build cache after updates, as the system
 * setting the updater follows.
 */
final class BuildCacheChoiceWriter extends Command
{
    /**
     * The choice that clears the cache; any other keeps it.
     */
    private const string CLEAR = 'clear';

    /**
     * {@inheritDoc}
     */
    protected $signature = 'journal:build-cache {choice : keep or clear}';

    /**
     * Names the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.updates.console.build_cache_choice_writer.description'));
    }

    /**
     * Stores the choice and gives success.
     */
    public function handle(CommandBus $commands): int
    {
        $isClearing = $this->argument('choice') === self::CLEAR;

        $commands->dispatch(new UpdateSettingCommand(UpdateFolder::CLEAR_BUILD_CACHE, $isClearing));

        return self::SUCCESS;
    }
}
