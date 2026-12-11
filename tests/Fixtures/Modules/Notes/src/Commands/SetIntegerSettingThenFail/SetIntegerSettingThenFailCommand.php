<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\SetIntegerSettingThenFail;

use App\Deprecated\Bus\Command;
use App\Deprecated\Settings\Dtos\SettingReference;

/**
 * Changes a whole-number setting as a nested command, then fails, so the change rolls back with the outer command.
 *
 * @extends Command<null>
 */
final readonly class SetIntegerSettingThenFailCommand extends Command
{
    public function __construct(
        public SettingReference $setting,
        public int $value,
        public int $expectedRevision,
    ) {}
}
