<?php

declare(strict_types=1);

namespace App\Engine\Settings\Commands\ResetSettings;

use App\Engine\Bus\Command;

/**
 * Removes the values of several settings, such as every changed setting of one section, so their defaults answer again.
 *
 * @extends Command<null>
 */
final readonly class ResetSettingsCommand extends Command
{
    /**
     * @param  list<string>  $keys
     */
    public function __construct(
        public array $keys,
    ) {}
}
