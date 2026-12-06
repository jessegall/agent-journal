<?php

declare(strict_types=1);

namespace App\Settings\Commands\SetStringChoice;

use App\Bus\Contracts\CommandHandler;
use App\Settings\Data\SettingsChange;
use App\Settings\Setting\OptionChangeStore;

/**
 * Stores the chosen option of a choice or backed enum setting that holds text.
 */
final readonly class SetStringChoiceHandler implements CommandHandler
{
    public function __construct(private OptionChangeStore $options) {}

    public function handle(SetStringChoiceCommand $command): SettingsChange
    {

        return $this->options->choose($command->setting, $command->selectedKey, $command->expectedRevision);
    }
}
