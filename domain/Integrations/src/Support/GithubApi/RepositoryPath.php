<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\RepositoryAddress;

/**
 * The repository a path of GitHub's API is about, and what follows its name there.
 */
final class RepositoryPath extends JournalDto
{
    /**
     * @param  RepositoryAddress  $address
     * @param  GithubPath  $rest  what follows the name of the repository; empty for the repository itself
     */
    private function __construct(public readonly RepositoryAddress $address, public readonly GithubPath $rest) {}

    /**
     * The repository of the path; none for a path that names none, or only its number.
     *
     * @param  GithubPath  $path
     * @return Option<self>
     */
    public static function in(GithubPath $path): Option
    {
        if (count($path->names) < 3 || $path->names[0] !== 'repos') {
            return new None();
        }

        [, $owner, $name] = $path->names;

        return RepositoryAddress::on(IntegrationManifestData::GIT_HOST, "{$owner}/{$name}")
            ->map(static fn (RepositoryAddress $address): self => new self($address, $path->after(3)));
    }

    /**
     * The address of what it is about, by the names that were read.
     */
    public function addressAt(string $host): string
    {
        $repository = "https://{$host}/repos/{$this->address->fullName()}";

        if ($this->rest->names === []) {
            return $repository;
        }

        return "{$repository}/{$this->rest->written()}";
    }
}
