<?php

declare(strict_types=1);

namespace App\Engine\Settings\Commands\ResetSetting;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use App\Engine\Settings\Events\SettingUpdated;
use App\Engine\Settings\Models\SettingValue;
use App\Engine\Settings\SettingDeclarationRegistry;
use App\Engine\Settings\SettingBounds;
use App\Engine\Settings\SettingBoundsReader;
use App\Engine\Settings\SettingDeclaration;
use Generator;

#[Handles(ResetSettingCommand::class)]
final readonly class ResetSettingHandler extends CommandHandler
{
    public function __construct(
        private SettingDeclarationRegistry $declarations,
        private SettingBoundsReader $bounds,
    ) {}

    /**
     * Resets the setting to its default, which those that read it learn as an update.
     */
    public function handle(ResetSettingCommand $command): Generator
    {
        $declaration = $this->declarations->find($command->key);
        $default = $declaration->flatMap(static fn (SettingDeclaration $found): Option => $found->defaultNumber());
        $bounds = $declaration->map($this->bounds->of(...))->getOrElse(new SettingBounds());

        SettingValue::reset($command->key, $bounds, $default);

        $this->declarations->forget();

        yield new SettingUpdated($command->key);
    }
}
