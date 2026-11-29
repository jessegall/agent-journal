<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Declarations;

use App\Connections\Integrations\Contracts\ModuleSource;
use App\Connections\Integrations\Enums\SourceType;
use App\Connections\Integrations\ManifestFields;

/**
 * Reads a manifest's source member; a manifest never names an absolute path on the machine it was written on.
 */
final class ModuleSources
{
    // A folder inside the code root: plain segments, never .. or an absolute path.
    private const string RELATIVE_FOLDER = '~^(\.|(?!\.\.?(/|$))[A-Za-z0-9._-]+(/(?!\.\.?(/|$))[A-Za-z0-9._-]+)*)$~';

    private const string GITHUB_REPOSITORY = '~^https://github\.com/[A-Za-z0-9._-]+/[A-Za-z0-9._-]+$~';

    public static function read(ManifestFields $fields): ModuleSource
    {
        $type = $fields->oneOf('type', SourceType::class);
        $folder = $fields->matching('path', self::RELATIVE_FOLDER, 'a folder inside the code root');

        if ($type === SourceType::Package) {
            $fields->onlyMembers(['type', 'path']);

            return new PackageSource($folder);
        }

        $fields->onlyMembers(['type', 'path', 'repository', 'ref']);

        return new GithubSource(
            $fields->matching('repository', self::GITHUB_REPOSITORY, 'a GitHub repository address'),
            $fields->string('ref'),
            $folder,
        );
    }
}
