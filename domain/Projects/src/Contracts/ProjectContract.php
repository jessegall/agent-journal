<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Options\Option;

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
     * Whether its files are only with the journal, so it can be published to a new repository.
     */
    public bool $isPublishable { get; }

    /**
     * The volume that holds its files; none for files elsewhere.
     *
     * @var Option<string>
     */
    public Option $repositoryVolume { get; }

    /**
     * The folder it works in; none while it has none.
     *
     * @var Option<string>
     */
    public Option $folderLocation { get; }
}
