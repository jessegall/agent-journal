<?php

declare(strict_types=1);

namespace Domain\Integrations;

use App\Engine\Options\Option;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Filesystem\Filesystem;

/**
 * The service that comes with the journal, GitHub, as its file describes it, read once per worker.
 */
#[Singleton]
final readonly class IntegrationRegistry
{
    public const string GITHUB_FILE = __DIR__.'/../resources/manifests/github.json';

    public function __construct(
        private Filesystem $files,
        private string $githubFile = self::GITHUB_FILE,
    ) {}

    /**
     * GitHub, as its file describes it.
     */
    public function github(): IntegrationManifestData
    {
        return once(
            fn (): IntegrationManifestData => IntegrationManifestData::from($this->files->json($this->githubFile)),
        );
    }

    /**
     * The service with the key; none for one that does not come with the journal.
     *
     * @param  string  $key
     * @return Option<IntegrationManifestData>
     */
    public function find(string $key): Option
    {
        return Option::when($key === IntegrationManifestData::GITHUB, $this->github(...));
    }

    /**
     * The service with the key; refused when it does not come with the journal.
     */
    public function get(string $key): IntegrationManifestData
    {
        return $this->find($key)->getOrThrow(IntegrationAccountRefused::unavailable());
    }
}
