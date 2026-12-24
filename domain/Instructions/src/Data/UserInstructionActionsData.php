<?php

declare(strict_types=1);

namespace Domain\Instructions\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Instructions\Commands\DeleteUserInstruction\DeleteUserInstructionCommand;
use Domain\Instructions\Commands\UpdateUserInstruction\UpdateUserInstructionCommand;
use Domain\Instructions\Models\UserInstruction;

/**
 * A piece's actions in its list item's menu and on its reader, built from the model.
 */
final class UserInstructionActionsData extends RecordActionsData
{
    /**
     * Switching the piece on or off, then deleting it.
     */
    public static function fromUserInstruction(UserInstruction $instruction): self
    {
        $switch = self::switchOf($instruction);

        $download = PageActionData::downloadOf(__('instructions.actions.download'), $instruction);

        return self::of([$download])
            ->withPrimaryAction($switch)
            ->withDelete(
                DeleteUserInstructionCommand::class,
                $instruction->id,
                __('instructions.actions.delete_question'),
                __('instructions.actions.deleted'),
            );
    }

    /**
     * Switching the piece off when agents read it, or on when they do not.
     */
    private static function switchOf(UserInstruction $instruction): PageActionData
    {
        $notice = __('instructions.actions.saved');

        if ($instruction->is_enabled) {
            return PageActionData::ofCommand(
                __('instructions.actions.disable'),
                UpdateUserInstructionCommand::class,
                $instruction->id,
                [
                    'enabled' => '0',
                    'notice' => $notice,
                ],
            );
        }

        return PageActionData::ofCommand(
            __('instructions.actions.enable'),
            UpdateUserInstructionCommand::class,
            $instruction->id,
            [
                'enabled' => '1',
                'notice' => $notice,
            ],
        );
    }
}
