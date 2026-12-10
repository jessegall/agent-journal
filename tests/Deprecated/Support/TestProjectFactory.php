<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support;

use App\Deprecated\Actors\Contracts\Actor;
use App\Deprecated\Projects\Contracts\ProjectOwned;
use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Projects\Models\Project;
use Database\Factories\LocalProjectFactory;

/**
 * The installation's own project with its default environment, as projects:local-provision makes them, made on first
 * use, for the agents and records a test makes.
 */
final class TestProjectFactory
{
    public static function local(): Project
    {
        return LocalProjectFactory::make();
    }

    /**
     * The local project as the owner of a record a test makes.
     */
    public static function localOwner(): ProjectOwner
    {
        return ProjectOwner::forProject(self::local()->id);
    }

    /**
     * The project a record made by this actor belongs to: an agent's own, the local project for anyone else.
     */
    public static function ownerOf(Actor $actor): ProjectOwner
    {
        if ($actor instanceof ProjectOwned) {
            return $actor->projectOwner();
        }

        return self::localOwner();
    }
}
