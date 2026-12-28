<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Scripts\Commands\ApproveScript\ApproveScriptCommand;
use Domain\Scripts\Commands\DeleteScript\DeleteScriptCommand;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Models\Script;

/**
 * A script's actions in its list item's menu and on its reader, built from the model.
 */
final class ScriptActionsData extends RecordActionsData
{
    /**
     * Testing the script as its main action, after approving it while it waits for that, then renaming and deleting it.
     */
    public static function fromScript(Script $script): self
    {
        $rename = CreationFormData::rename(
            DialogReferenceData::to(UpdateScriptCommand::class),
            $script->name,
            'name',
            route('scripts.update', $script->id),
        );

        return self::approvalOf($script)
            ->withPrimaryAction(self::testOf($script))
            ->withForm(__('core.frontend.words.rename'), $rename)
            ->withDelete(
                DeleteScriptCommand::class,
                $script->id,
                __('scripts.actions.delete_question'),
                __('scripts.actions.deleted'),
            );
    }

    /**
     * Approve while the script waits for it, and nothing otherwise.
     */
    private static function approvalOf(Script $script): self
    {
        $actions = self::of([]);

        if (! $script->needsApproval()) {
            return $actions;
        }

        foreach ($script->firstNewestRevision() as $newest) {
            $approve = PageActionData::ofCommand(
                __('scripts.actions.approve'),
                ApproveScriptCommand::class,
                $script->id,
                ['revisionId' => $newest->id],
            );

            $actions = $actions->withPrimaryAction($approve);
        }

        return $actions;
    }

    /**
     * Run tests, which runs the cases of the newest test run again; Test, which opens the Test panel to write the first
     * cases, while the script has no test run.
     */
    private static function testOf(Script $script): PageActionData
    {
        if ($script->hasTestRuns()) {
            return PageActionData::post(__('scripts.actions.run_tests'), route('scripts.test-runs.store', $script->id));
        }

        return PageActionData::visit(__('scripts.actions.test'), route('scripts.test', $script->id));
    }
}
