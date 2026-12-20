<?php

declare(strict_types=1);

namespace Domain\Integrations;

use App\Engine\Options\Option;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\ManifestDiagnostic;
use Domain\Integrations\Dto\ManifestReading;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Support\IntegrationManifestReader;
use Illuminate\Container\Attributes\Singleton;

/**
 * The services the release's service files offer, read once per worker, and why any file was left out.
 */
#[Singleton]
final readonly class IntegrationRegistry
{
    /**
     * The folder of the service files the release ships.
     */
    public const string FOLDER = __DIR__.'/../resources/manifests';

    public function __construct(
        private IntegrationManifestReader $reader,
        private string $folder = self::FOLDER,
    ) {}

    /**
     * Every service offered, sorted by key.
     *
     * @return list<IntegrationManifestData>
     */
    public function all(): array
    {
        return array_values($this->reading()->services);
    }

    /**
     * The keys of every service offered, sorted.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        return array_keys($this->reading()->services);
    }

    /**
     * The service with the key, when it connects with a token; none for any other.
     *
     * @param  string  $key
     * @return Option<IntegrationManifestData>
     */
    public function findWithToken(string $key): Option
    {
        return $this->find($key)->filterNot(
            static fn (IntegrationManifestData $service): bool => $service->offersProjects(),
        );
    }

    /**
     * The service with the key; none when no checked file offers it.
     *
     * @param  string  $key
     * @return Option<IntegrationManifestData>
     */
    public function find(string $key): Option
    {
        return Option::fromArraysValue($this->reading()->services, $key);
    }

    /**
     * The service with the key; refused when no checked file offers it.
     */
    public function get(string $key): IntegrationManifestData
    {
        return $this->find($key)->getOrThrow(IntegrationAccountRefused::unavailable());
    }

    /**
     * Why each file left out was left out; none when every file was offered.
     *
     * @return list<ManifestDiagnostic>
     */
    public function diagnostics(): array
    {
        return $this->reading()->diagnostics;
    }

    /**
     * Whether a checked file offers the journal's GitHub project flow.
     */
    public function offersGithubProjects(): bool
    {
        return $this->find(IntegrationManifestData::GITHUB)->filter(self::offersProjects(...))->isDefined();
    }

    /**
     * The reading of the folder, made once.
     */
    private function reading(): ManifestReading
    {
        return once(fn (): ManifestReading => $this->reader->readFolder($this->folder));
    }

    /**
     * Whether the service brings the journal's GitHub project flow.
     */
    private static function offersProjects(IntegrationManifestData $service): bool
    {
        return $service->offersProjects();
    }
}
