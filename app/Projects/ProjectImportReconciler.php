<?php

declare(strict_types=1);

namespace App\Projects;

use App\Accounts\Enums\CommandEntry;
use App\Bus\JournalCommands;
use App\Models\Projects\ProjectImport;
use App\Projects\Commands\StartProjectClone\StartProjectCloneCommand;
use Carbon\CarbonImmutable;

/**
 * After a restart or a lost answer, places the clone of every import that has not ended again, under its existing
 * attempt and a new delivery, so the helper reads the receipts on the volume and the import finishes once.
 */
final readonly class ProjectImportReconciler
{
    private const string TRUSTED_ENTRY = 'project import reconciler';

    /**
     * The most imports one pass looks at; the next pass takes the rest.
     */
    public const int PASS_MAXIMUM = 50;

    public function __construct(private JournalCommands $commands) {}

    public function reconcile(CarbonImmutable $now): void
    {
        foreach (ProjectImport::findNonterminalBefore($now->subMinutes(10), self::PASS_MAXIMUM) as $import) {
            $this->commands->runAsJournal(
                CommandEntry::HostControl,
                self::TRUSTED_ENTRY,
                new StartProjectCloneCommand($import->id, $import->attempt, $now->getTimestamp()),
            );
        }
    }
}
