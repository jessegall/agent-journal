<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Enums\ImportStatus;
use Domain\Projects\Resources\ProjectTransferResource;

/**
 * A project as other domains get it: its name, its owner and where its files are.
 */
interface ProjectContract extends ApiRecord
{
    /**
     * The actor it belongs to.
     */
    public string $actorId { get; }

    /**
     * The name it goes by.
     */
    public string $name { get; }

    /**
     * The few letters that stand before the number of its tasks.
     */
    public string $shortName { get; }

    /**
     * Whether agents and demos may use a Docker of this project.
     */
    public bool $isDockerAllowed { get; }

    /**
     * The branch its work starts from; none while Git decides.
     *
     * @var Option<string>
     */
    public Option $branch { get; }

    /**
     * The ignored files a new copy of it takes from its folder, as the owner listed them.
     *
     * @var list<string>
     */
    public array $alsoSend { get; }

    /**
     * The project it joined, which holds the folder of both; none for a project that holds its own.
     *
     * @var Option<string>
     */
    public Option $joinedProjectId { get; }

    /**
     * The folder it works in; none while it has none.
     *
     * @var Option<string>
     */
    public Option $folderLocation { get; }

    /**
     * The folder on a user's machine it is linked to, none while it is linked to none; given with its connection.
     *
     * @return Option<string>
     */
    public function linkedFolder(): Option;

    /**
     * The user the key of the shown link acts as: who linked the folder, or the owner while none is known.
     */
    public function keyUser(): string;

    /**
     * Whether a link holds the folder now, on the machine the user calls so; any machine while the name is unknown.
     *
     * @param  string  $folder
     * @param  string  $userId
     * @param  Option<string>  $machineName
     * @param  Option<string>  $machineMark  the digest of the mark of the machine
     * @return bool
     */
    public function isLinkedTo(
        string $folder,
        string $userId,
        Option $machineName = new None(),
        Option $machineMark = new None(),
    ): bool;

    /**
     * The state of its newest copy in the journal, in words; given with its connection.
     */
    public function copyState(): string;

    /**
     * Whether its files are only with the journal, so it can be published to a new repository; given with its
     * repository.
     */
    public function isPublishable(): bool;

    /**
     * The address its repository is cloned from over HTTPS, none for a project without one; given with its repository.
     *
     * @return Option<string>
     */
    public function repositoryAddress(): Option;

    /**
     * The volume that holds its files, none for files elsewhere; given with its repository.
     *
     * @return Option<string>
     */
    public function repositoryVolume(): Option;

    /**
     * The checkout it was found by; given for the project of an assignment.
     */
    public function checkout(): ProjectCheckoutContract;

    /**
     * The checkouts of it that have not ended, the oldest first; given with its working checkouts.
     *
     * @return list<ProjectCheckoutContract>
     */
    public function openCheckouts(): array;

    /**
     * How far the try of its import with the id came; given with its imports.
     */
    public function importStatusOf(string $fillId): ImportStatus;

    /**
     * The selected transfer with the id. None if the project has no selected transfer with that id.
     *
     * @param  string  $transferId
     * @return Option<ProjectTransferResource>
     *
     * @throws RelationNotSelected when transfers were not selected
     */
    public function transferById(string $transferId): Option;
}
