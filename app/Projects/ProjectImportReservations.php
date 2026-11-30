<?php

declare(strict_types=1);

namespace App\Projects;

use App\Exceptions\HostUnavailable;
use App\Models\Projects\Host;
use App\Models\Projects\ProjectImport;
use App\Projects\Contracts\ImportAccess;
use App\Projects\Exceptions\ProjectImportRefused;
use App\Projects\Exceptions\UnsafeRepository;
use App\Support\ActorReference;

/**
 * Reserves an import on the journal's own host under the owner's request key, holding the owner to a few loads at
 * once; the same key, address and way in is the import reserved first, which asks for no second clone, and the same
 * key with another way in is refused.
 */
final readonly class ProjectImportReservations
{
    /**
     * The most imports one owner has loading at once.
     */
    public const int OPEN_LIMIT = 3;

    public function reserve(
        ActorReference $owner,
        string $requestKey,
        string $repository,
        ImportAccess $access,
    ): ProjectImport {
        $host = Host::findImportHost()->getOrThrow(HostUnavailable::forImports());

        $open = ProjectImport::findOpenPageOf($owner, null);

        if (count($open->items()) >= self::OPEN_LIMIT) {
            throw UnsafeRepository::tooManyOpen(self::OPEN_LIMIT);
        }

        $import = ProjectImport::create($owner, $requestKey, $repository, $host->id);

        if ($import->wasRecentlyCreated) {
            $access->attachTo($import);

            return $import;
        }

        if (! $access->matches($import)) {
            throw ProjectImportRefused::keyReused($requestKey);
        }

        return $import;
    }
}
