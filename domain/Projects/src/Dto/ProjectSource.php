<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\MatchRemover;
use Domain\Projects\Enums\ProjectSourceType;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;

/**
 * Where a project's files come from: the type, and the folder or the repository itself when it has one.
 */
final class ProjectSource extends JournalDto
{
    /**
     * The host that needs no mention before a repository.
     */
    private const string FAMILIAR_HOST = 'github.com';

    /**
     * A remote written for SSH: with its scheme, or in short as user@host:path.
     */
    private const string SSH_PATTERN = '#^(ssh://|[^@/:]+@[^/:]+:)#i';

    /**
     * @param  ProjectSourceType  $type
     * @param  Option<string>  $location
     */
    public function __construct(
        public readonly ProjectSourceType $type,
        public readonly Option $location = new None(),
    ) {}

    /**
     * The source of the project: the folder it is linked to, else its repository, else its folder on the server.
     */
    public static function fromProject(Project $project): self
    {
        foreach ($project->linkedFolder() as $folder) {
            return new self(ProjectSourceType::Machine, new Some($folder));
        }

        foreach ($project->remoteAddress() as $address) {
            return new self(ProjectSourceType::Repository, new Some(self::repositoryOf($address)));
        }

        foreach (self::serverFolderOf($project) as $storage) {
            return new self(ProjectSourceType::Server, new Some($storage->location));
        }

        return new self(ProjectSourceType::Journal);
    }

    /**
     * The type and the place in one line, with a home folder written as ~.
     */
    public function line(): string
    {
        foreach ($this->location as $location) {
            return __('projects.source.line', [
                'type' => $this->type->label(),
                'location' => self::homeShortened($location),
            ]);
        }

        return $this->type->label();
    }

    /**
     * The folder on the server agents work from; none when the files stand in a volume.
     *
     * @param  Project  $project
     * @return Option<ProjectStorage>
     */
    private static function serverFolderOf(Project $project): Option
    {
        return Option::fromValue($project->readySources->first())
            ->filter(static fn (ProjectStorage $storage): bool => $storage->type->is(StorageType::Folder));
    }

    /**
     * The repository as a user writes it: owner/repository on the familiar host, the host and the path elsewhere.
     */
    public static function repositoryOf(string $remote): string
    {
        $address = MatchRemover::remove('#(\.git)?/*$#', self::hostAndPathOf($remote));
        $familiarPrefix = self::FAMILIAR_HOST.'/';

        if (str_starts_with($address, $familiarPrefix)) {
            return substr($address, strlen($familiarPrefix));
        }

        return $address;
    }

    /**
     * The page of the repository on the familiar host; none for one elsewhere.
     *
     * @param  string  $remote
     * @return Option<string>
     */
    public static function siteOf(string $remote): Option
    {
        $repository = self::repositoryOf($remote);
        $isFamiliar = str_starts_with(self::hostAndPathOf($remote), self::FAMILIAR_HOST.'/');

        return Option::when($isFamiliar, 'https://'.self::FAMILIAR_HOST."/{$repository}");
    }

    /**
     * The address a public repository is cloned from over HTTPS, without the user or sign-in the remote holds; none for
     * a remote that is a folder.
     *
     * @param  string  $remote
     * @return Option<string>
     */
    public static function cloneAddressOf(string $remote): Option
    {
        $hostAndPath = self::hostAndPathOf($remote);
        $hasHost = preg_match('#^[^/.~][^/]*/.#', $hostAndPath) === 1;

        return Option::when($hasHost, "https://{$hostAndPath}");
    }

    /**
     * The address a new project is cloned from: that on the web for a remote written for SSH, and any other as it is
     * written.
     */
    public static function webAddressOf(string $remote): string
    {
        if (preg_match(self::SSH_PATTERN, $remote) === 1) {
            return self::cloneAddressOf($remote)->getOrElse($remote);
        }

        return $remote;
    }

    /**
     * The host and the path of the remote, whatever way it is reached. The port of SSH is left out, as the web does not
     * use it; in the short form without a scheme all that follows the colon is the path.
     */
    private static function hostAndPathOf(string $remote): string
    {
        $withoutPort = (string) preg_replace('#^(ssh://[^/:]+):\d+/#i', '$1/', $remote);
        $withoutScheme = MatchRemover::remove('#^[a-z+]+://#i', $withoutPort);
        $withoutUser = MatchRemover::remove('#^[^@/]+@#', $withoutScheme);
        $isShort = $withoutScheme === $remote;
        $pathStart = $isShort ? '#^([^/:]+):#' : '#^([^/:]+):(?!\d)#';

        return (string) preg_replace($pathStart, '$1/', $withoutUser);
    }

    /**
     * The folder with a home folder on macOS or Linux written as ~.
     */
    private static function homeShortened(string $folder): string
    {
        return (string) preg_replace('#^/(Users|home)/[^/]+#', '~', $folder);
    }
}
