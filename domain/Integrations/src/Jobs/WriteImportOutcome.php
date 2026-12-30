<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\Contracts\Job;
use Domain\Core\Agents\InboxSubject;
use Domain\Integrations\Enums\ImportCheck;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Support\OutcomeWriter;

/**
 * Writes in the chat of an agent what came of the check of its import, so it goes on.
 */
final readonly class WriteImportOutcome implements Job
{
    public function __construct(public string $importId) {}

    /**
     * Writes it as the owner of the account; nothing for an import that was not asked for in a chat.
     */
    public function handle(OutcomeWriter $outcomes): void
    {
        foreach (RepositoryImport::findById($this->importId) as $import) {
            $worked = $import->work_subjects ?? [];

            foreach (array_slice($worked, 0, 1) as $subject) {
                foreach (InboxSubject::inboxIdOf($subject) as $inboxId) {
                    $outcomes->say($inboxId, $import->account->owner_actor_id, self::textOf($import));
                }
            }
        }
    }

    /**
     * What the line says of the check.
     */
    private static function textOf(RepositoryImport $import): string
    {
        $values = ['repository' => $import->repository];

        if ($import->check_status->is(ImportCheck::Passed)) {
            return __('integrations.import_message.passed', $values);
        }

        return __('integrations.import_message.refused', [
            ...$values,
            'reason' => $import->refusal->get()->words($import->repository, $import->branch),
        ]);
    }
}
