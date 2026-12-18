<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\ManifestDiagnosticData;
use Domain\Integrations\Dto\ManifestReading;
use Domain\Integrations\Enums\ManifestProblem;
use Domain\Integrations\Exceptions\ManifestRefused;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Finder\SplFileInfo;
use Throwable;

/**
 * Reads a folder of service files into the services they offer, leaving out each file that fails its checks with a
 * diagnostic that names the file, the field and the problem.
 */
final readonly class IntegrationManifestReader
{
    /**
     * The most entries a folder of service files holds.
     */
    public const int FILE_LIMIT = 32;

    /**
     * The most bytes one service file holds.
     */
    public const int BYTE_LIMIT = 65536;

    /**
     * The name a service file must have: its key, then .json.
     */
    private const string FILE_NAME = '/\A[a-z][a-z0-9_]{0,31}\.json\z/';

    /**
     * The sign-in the GitHub service must declare, the one the journal's own GitHub flow uses.
     */
    private const array GITHUB_SIGN_IN = [
        'host' => 'api.github.com',
        'format' => 'bearer_get',
        'identity' => '/user',
        'subject' => 'id',
        'login' => 'login',
        'cli' => true,
        'connect' => 'github_project',
    ];

    public function __construct(
        private Filesystem $files,
        private IntegrationManifestShape $shape,
    ) {}

    /**
     * The services of every service file in the folder, sorted by key; none when the folder cannot be read or holds too
     * many entries.
     */
    public function readFolder(string $folder): ManifestReading
    {
        if (! $this->files->isDirectory($folder)) {
            return self::refusedFolder(ManifestProblem::FolderUnreadable);
        }

        $entries = array_values(array_filter($this->files->files($folder, true), self::isVisible(...)));

        if (count($entries) > self::FILE_LIMIT) {
            return self::refusedFolder(ManifestProblem::TooMany);
        }

        $services = [];
        $diagnostics = [];

        foreach ($entries as $entry) {
            try {
                $service = $this->read($entry);

                $services[$service->key] = $service;
            } catch (ManifestRefused $refused) {
                $diagnostics[] = ManifestDiagnosticData::fromRefusal($entry->getFilename(), $refused);
            } catch (ValidationException $invalid) {
                $field = (string) array_key_first($invalid->errors());
                $fileName = $entry->getFilename();

                $diagnostics[] = ManifestDiagnosticData::of($fileName, $field, ManifestProblem::InvalidValue);
            } catch (Throwable) {
                $diagnostics[] = ManifestDiagnosticData::of($entry->getFilename(), 'document', ManifestProblem::Unreadable);
            }
        }

        ksort($services);

        return new ManifestReading($services, $diagnostics);
    }

    /**
     * The service one file declares, refused at its first fault.
     */
    private function read(SplFileInfo $entry): IntegrationManifestData
    {
        if (preg_match(self::FILE_NAME, $entry->getFilename()) !== 1) {
            throw ManifestRefused::at('file', ManifestProblem::FileName);
        }

        if ($entry->isLink() || ! $entry->isFile()) {
            throw ManifestRefused::at('file', ManifestProblem::NotRegularFile);
        }

        if ($entry->getSize() > self::BYTE_LIMIT) {
            throw ManifestRefused::at('file', ManifestProblem::TooLarge);
        }

        $text = $this->files->get($entry->getPathname());

        $this->shape->check($text);

        $values = json_decode($text, true, IntegrationManifestShape::DEPTH_LIMIT, JSON_THROW_ON_ERROR);
        $service = IntegrationManifestData::validateAndCreate($values);

        $this->assertOffered($service, $entry->getFilename());

        return $service;
    }

    /**
     * Refuses a service whose file is not named after its key, a GitHub service that does not sign in as the journal's
     * GitHub flow does, another service that takes what only GitHub may, and reads the service cannot make.
     */
    private function assertOffered(IntegrationManifestData $service, string $fileName): void
    {
        if ($fileName !== "{$service->key}.json") {
            throw ManifestRefused::at('key', ManifestProblem::FileName);
        }

        if ($service->key === IntegrationManifestData::GITHUB && self::signInOf($service) !== self::GITHUB_SIGN_IN) {
            throw ManifestRefused::at('signIn', ManifestProblem::GithubSignIn);
        }

        if ($service->key !== IntegrationManifestData::GITHUB) {
            self::assertTokenService($service);
        }

        $service->assertReadsDeclared();
    }

    /**
     * Refuses a service other than GitHub that takes GitHub's command line or project flow, or whose identity read its
     * way of reading does not accept.
     */
    private static function assertTokenService(IntegrationManifestData $service): void
    {
        if ($service->signIn->cli) {
            throw ManifestRefused::at('signIn.cli', ManifestProblem::InvalidValue);
        }

        if ($service->offersProjects()) {
            throw ManifestRefused::at('pages.connect', ManifestProblem::InvalidValue);
        }

        if (! $service->signIn->accepts($service->signIn->identity)) {
            throw ManifestRefused::at('signIn.identity', ManifestProblem::InvalidValue);
        }
    }

    /**
     * The values of the service that decide how it signs in.
     *
     * @param  IntegrationManifestData  $service
     * @return array<string, string|bool>
     */
    private static function signInOf(IntegrationManifestData $service): array
    {
        return [
            'host' => $service->host,
            'format' => $service->signIn->format->value,
            'identity' => $service->signIn->identity,
            'subject' => $service->signIn->subject,
            'login' => $service->signIn->login,
            'cli' => $service->signIn->cli,
            'connect' => $service->pages->connect->value,
        ];
    }

    /**
     * A reading of a folder that offers no service, for the problem with the folder itself.
     */
    private static function refusedFolder(ManifestProblem $problem): ManifestReading
    {
        $diagnostic = ManifestDiagnosticData::of('manifests', 'folder', $problem);

        return new ManifestReading([], [$diagnostic]);
    }

    /**
     * Whether the entry is not hidden.
     */
    private static function isVisible(SplFileInfo $entry): bool
    {
        return ! str_starts_with($entry->getFilename(), '.');
    }
}
