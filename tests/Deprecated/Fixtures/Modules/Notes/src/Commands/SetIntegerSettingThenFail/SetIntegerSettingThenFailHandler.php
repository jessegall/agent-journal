<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\SetIntegerSettingThenFail;

use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Settings\Commands\SetSetting\SetSettingCommand;
use App\Deprecated\Settings\Dtos\IntegerSettingValue;
use Tests\Fixtures\Modules\Notes\Exceptions\NoteWorkFailed;

final class SetIntegerSettingThenFailHandler implements CommandHandler
{
    public function __construct(private readonly CommandBus $bus) {}

    public function handle(SetIntegerSettingThenFailCommand $command): void
    {
        $this->bus->run(
            new SetSettingCommand(
                $command->setting,
                new IntegerSettingValue($command->value),
                $command->expectedRevision,
            ),
        );

        throw NoteWorkFailed::afterNestedWork();
    }
}
