<?php

declare(strict_types=1);

namespace Domain\Instructions\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Instructions\Commands\ApproveUserInstruction\ApproveUserInstructionCommand;
use Domain\Instructions\Commands\DeleteUserInstruction\DeleteUserInstructionCommand;
use Domain\Instructions\Commands\RefuseUserInstruction\RefuseUserInstructionCommand;
use Domain\Instructions\Commands\UpdateUserInstruction\UpdateUserInstructionCommand;
use Domain\Instructions\Enums\InstructionStatus;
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
        $actions = self::of([PageActionData::downloadOf(__('instructions.actions.download'), $instruction)]);

        foreach (self::mainActionsOf($instruction) as $action) {
            $actions = $actions->withPrimaryAction($action);
        }

        return $actions->withDelete(
            DeleteUserInstructionCommand::class,
            $instruction->id,
            __('instructions.actions.delete_question'),
            __('instructions.actions.deleted'),
        );
    }

    /**
     * Lets agents follow the proposal.
     */
    public static function approveAction(UserInstruction $instruction): PageActionData
    {
        return PageActionData::ofCommand(
            __('instructions.actions.approve'),
            ApproveUserInstructionCommand::class,
            $instruction->id,
        );
    }

    /**
     * What a user does first with the instruction: approve or refuse a proposal, or switch an active one; nothing for a
     * refused one.
     *
     * @param  UserInstruction  $instruction
     * @return list<PageActionData>
     */
    private static function mainActionsOf(UserInstruction $instruction): array
    {
        return match ($instruction->status) {
            InstructionStatus::Proposed => [self::approveAction($instruction), self::refuseAction($instruction)],
            InstructionStatus::Active => [self::switchOf($instruction)],
            InstructionStatus::Refused => [],
        };
    }

    /**
     * Turns the proposal down, once that is confirmed.
     */
    private static function refuseAction(UserInstruction $instruction): PageActionData
    {
        return PageActionData::ofCommand(
            __('instructions.actions.refuse'),
            RefuseUserInstructionCommand::class,
            $instruction->id,
        )->withConfirm(__('instructions.actions.refuse_question'))->asDangerous();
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
