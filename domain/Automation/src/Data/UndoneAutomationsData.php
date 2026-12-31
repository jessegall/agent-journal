<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Http\Pages\Contracts\ActionNotice;
use Override;

/**
 * What Undo did with the automations made from examples: how many it deleted, and which it left because somebody changed
 * them.
 */
final class UndoneAutomationsData extends JournalData implements ActionNotice
{
    /**
     * @param  int  $deletedCount
     * @param  list<string>  $keptTitles
     */
    public function __construct(
        public readonly int $deletedCount,
        public readonly array $keptTitles,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actionNotice(): string
    {
        $deleted = trans_choice('automation.use_example.deleted', $this->deletedCount);

        if ($this->keptTitles === []) {
            return $deleted;
        }

        return __('automation.use_example.kept', [
            'deleted' => $deleted,
            'names' => implode(', ', $this->keptTitles),
        ]);
    }
}
