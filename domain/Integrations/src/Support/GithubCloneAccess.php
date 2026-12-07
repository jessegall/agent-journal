<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Projects\Contracts\ProjectCloneAccess;
use App\Projects\Data\CloneProgressData;
use App\Projects\Dtos\Support\CloneAccess;
use Domain\Integrations\Commands\RecordGithubCloneProgress\RecordGithubCloneProgressCommand;
use Domain\Integrations\Models\GithubImport;
use Illuminate\Contracts\Encryption\Encrypter;

final readonly class GithubCloneAccess implements ProjectCloneAccess
{
    public function __construct(
        private Encrypter $encryption,
        private JournalCommandDispatcher $commands,

    ) {}

    public function digest(string $importId, string $generation): string
    {
        return hash('sha256', $this->credential($importId, $generation));
    }

    public function isActive(string $operationId, string $generation): bool
    {
        return $this->active($operationId, $generation) !== null;
    }

    public function authorization(string $operationId, string $generation): CloneAccess
    {
        $import = $this->active($operationId, $generation);

        if ($import === null) {
            throw RoutineActionFailed::withCode('github_clone_ended');
        }

        $credential = $this->credential($operationId, $generation);
        $relay = "/integrations/github/clones/{$import->id}/repository.git";
        $origin = "https://github.com/{$import->full_name}.git";

        return new CloneAccess($relay, "Authorization: Bearer {$credential}", $origin);
    }

    public function publish(string $operationId, string $generation, CloneProgressData $progress): void
    {
        if ($this->isActive($operationId, $generation)) {
            $command = new RecordGithubCloneProgressCommand($operationId, $progress);
            $this->commands->runAsJournal(CommandEntry::DriverWorker, 'repository clone', $command);
        }
    }

    private function active(string $operationId, string $generation): GithubImport|null
    {
        $import = ReadGithubClone::forId($operationId);

        if ($this->hasNoCurrentClone($import, $generation)) {
            return null;
        }

        return $import;
    }

    private function credential(string $importId, string $generation): string
    {
        return hash_hmac('sha256', "github-clone/{$importId}/{$generation}", $this->encryption->getKey());
    }

    /** @phpstan-assert-if-false !=null $import */
    private function hasNoCurrentClone(\Domain\Integrations\Models\GithubImport|null $import, string $generation): bool
    {
        return $import === null || ! $import->isCloningWithGeneration($generation);
    }
}
