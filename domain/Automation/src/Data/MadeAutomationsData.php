<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\UndoableNotice;
use Domain\Automation\Commands\UndoExampleAutomations\UndoExampleAutomationsCommand;
use Override;

/**
 * The automations made from examples together, each at the same version, as all are made in the same steps.
 */
final class MadeAutomationsData extends JournalData implements UndoableNotice
{
    /**
     * @param  list<string>  $automationIds
     * @param  int  $version
     */
    public function __construct(
        public readonly array $automationIds,
        public readonly int $version,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actionNotice(): string
    {
        return trans_choice('automation.use_example.created', count($this->automationIds));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function undoAction(): PageActionData
    {
        $href = ReaderActionAddress::withoutRecord(UndoExampleAutomationsCommand::class, [
            'automationIds' => $this->automationIds,
            'version' => $this->version,
        ]);

        return PageActionData::post(__('core.frontend.words.undo'), $href);
    }
}
