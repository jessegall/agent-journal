<?php

declare(strict_types=1);

namespace App\Projects\Commands\ImportProject;

use App\Bus\Contracts\CommandHandler;
use App\Exceptions\HostUnavailable;
use App\Models\Projects\Host;
use App\Models\Projects\ProjectImport;
use App\Projects\Exceptions\UnsafeRepository;
use App\Projects\PublicRepositories;

/**
 * Checks the address is a public repository, holds the owner to a few loads at once, and reserves the import on the
 * journal's own host; the same key and address is the import reserved first, which asks for no second clone.
 */
final readonly class ImportProjectHandler implements CommandHandler
{
    /**
     * The most imports one owner has loading at once.
     */
    public const int OPEN_MAXIMUM = 3;

    public function __construct(private PublicRepositories $repositories) {}

    public function handle(ImportProjectCommand $command): string
    {
        $repository = $this->repositories->publicUrl($command->repository);
        $owner = $command->dispatchedBy();
        $host = Host::findImportHost() ?? throw HostUnavailable::forImports();

        $projectImport = ProjectImport::findOpenPageOf($owner, null);

        if (count($projectImport->items()) >= self::OPEN_MAXIMUM) {
            throw UnsafeRepository::tooManyOpen(self::OPEN_MAXIMUM);
        }

        return ProjectImport::create($owner, $command->requestKey, $repository, $host->id)->id;
    }
}
