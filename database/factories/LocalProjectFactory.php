<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Resolvers\Projects\ProjectResolver;

/**
 * The journal's own project for the records a factory or a test makes: the one already there, or a new one under the
 * journal's label.
 */
final class LocalProjectFactory
{
    private const string LABEL = 'Journal';

    public static function make(): Project
    {
        $local = ProjectResolver::localWhenMade()->resolve();

        return $local->getOrCall(self::newLocal(...));
    }

    private static function newLocal(): Project
    {
        $isFolderNameTaken = Project::query()->withFolderName(Project::resolveFolderName(self::LABEL))->exists();

        return Project::create(Project::localKey(), self::LABEL, $isFolderNameTaken);
    }
}
