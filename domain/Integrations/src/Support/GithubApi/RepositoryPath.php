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
     * @param  string  $rest  what follows the name of the repository; empty for the repository itself
     */
    private function __construct(public readonly RepositoryAddress $address, public readonly string $rest) {}

    /**
     * The repository of the path; none for a path that names none, or only its number.
     *
     * @param  string  $path
     * @return Option<self>
     */
    public static function in(string $path): Option
    {
        if (preg_match('#^repos/([^/]+/[^/]+)(?:/(.+))?$#D', $path, $matches) !== 1) {
            return new None();
        }

        return RepositoryAddress::on(IntegrationManifestData::GIT_HOST, $matches[1])
            ->map(static fn (RepositoryAddress $address): self => new self($address, $matches[2] ?? ''));
    }
}
