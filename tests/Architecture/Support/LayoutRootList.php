<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * What may sit directly under app and under a package's src: Laravel's role
 * folders and the named root files.
 */
final readonly class LayoutRootList
{
    private const array CORE_ROOT_FILES = [
        'Entity.php',
        'CoreCommandCatalogue.php',
        'CorePageCatalogue.php',
        'CoreMcpToolCatalogue.php',
    ];

    /**
     * The role folders a root may hold; Actions is Access's alone, which FolderLayoutTest checks on its own.
     */
    private const array ROLE_FOLDERS = [
        'Actions',
        'Api',
        'Attributes',
        'Casts',
        'CommandMiddleware',
        'Commands',
        'Concerns',
        'Console',
        'Contracts',
        'Data',
        'Declarations',
        'Dtos',
        'Enums',
        'Events',
        'Exceptions',
        'Http',
        'Jobs',
        'Listeners',
        'Mcp',
        'Models',
        'Observers',
        'Pages',
        'Pipelines',
        'Pipes',
        'Policies',
        'Providers',
        'Queries',
        'Repositories',
        'Resolvers',
        'Resources',
        'Support',
        'Values',
    ];

    /**
     * The subject folders of the subject-first layout, each holding its own subject's classes.
     */
    private const array SUBJECT_FOLDERS = [
        'Access',
        'Accounts',
        'Actors',
        'Agents',
        'Assignments',
        'Bus',
        'Docker',
        'Domains',
        'Drivers',
        'Inboxes',
        'Installation',
        'Messages',
        'Notifications',
        'Processes',
        'Profiles',
        'Projects',
        'Records',
        'Scripts',
        'Search',
        'Sessions',
        'Settings',
        'Setups',
        'Sharing',
        'Shell',
        'Skills',
        'States',
    ];

    /**
     * Core's roots.
     */
    public static function core(): self
    {
        return new self();
    }

    /**
     * A package's src roots, the same role folders as Core's.
     */
    public static function package(): self
    {
        return new self();
    }

    /**
     * The folders and files of a root that are neither a role folder nor an allowed root file, each as given.
     *
     * @param  list<string>  $folders  root-relative folder names
     * @param  list<string>  $files  root-relative file names
     * @param  list<string>  $rootFiles  the file names allowed at this root
     * @return list<string>
     */
    public function misplaced(array $folders, array $files, array $rootFiles): array
    {
        $looseFiles = array_filter(array_diff($files, $rootFiles), self::isNotSubjectRootFile(...));

        return [
            ...array_values(array_diff($folders, self::ROLE_FOLDERS, self::SUBJECT_FOLDERS)),
            ...array_values($looseFiles),
        ];
    }

    /**
     * A subject's root holds its entity, its base command, its targets and their readers, such as ProjectEntity.php,
     * ProjectCommand.php, ProjectTarget.php and ReadsProjectTarget.php.
     */
    private static function isNotSubjectRootFile(string $file): bool
    {
        return preg_match('/^(Reads\w+Target|\w+(Entity|Command|Target))\.php$/', $file) !== 1;
    }

    /**
     * @return list<string>
     */
    public static function coreRootFiles(): array
    {
        return self::CORE_ROOT_FILES;
    }
}
