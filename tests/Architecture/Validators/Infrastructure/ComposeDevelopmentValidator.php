<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use Override;
use Symfony\Component\Yaml\Yaml;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every service using the application image must also run from the project checkout in development.
 *
 * @extends CodeValidator<string>
 */
final readonly class ComposeDevelopmentValidator extends CodeValidator
{
    private const string INSTALLED = 'compose.yaml';

    private const string DEVELOPMENT = 'compose.override.yaml';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [self::INSTALLED, self::DEVELOPMENT];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [base_path(self::INSTALLED), base_path(self::DEVELOPMENT)];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        /**
         * @var array{services: array<string, array{
         *     image?: string, command?: list<string>, volumes?: list<string>
         * }>} $compose
         */
        $compose = Yaml::parse($file->code, Yaml::PARSE_CUSTOM_TAGS);

        if (basename($file->path) === self::INSTALLED) {
            $appImage = $compose['services']['app']['image'] ?? '';
            $services = array_filter(
                $compose['services'],
                static fn (array $service): bool => ($service['image'] ?? '') === $appImage,
            );
        } else {
            $services = array_filter($compose['services'], self::runsFromCheckout(...));
        }

        return array_keys($services);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $files = [];

        foreach ($facts as $path => $services) {
            $files[basename($path)] = $services;
        }

        $missing = array_diff($files[self::INSTALLED] ?? [], $files[self::DEVELOPMENT] ?? []);

        return array_values($missing);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Give the service the development image, checkout and storage mounts, and restart-on-change command.';
    }

    /**
     * Whether the service has the image, command and mounts that development shares with the app.
     *
     * @param  array{image?: string, command?: list<string>, volumes?: list<string>}  $service
     */
    private static function runsFromCheckout(array $service): bool
    {
        $volumes = $service['volumes'] ?? [];

        return ($service['image'] ?? '') === '${COMPOSE_PROJECT_NAME}-development'
            && ($service['command'][1] ?? '') === '.docker/dev/restart-on-change.sh'
            && in_array('${JOURNAL_SOURCE_FOLDER:-.}:/app', $volumes, true)
            && in_array('./storage:/app/storage', $volumes, true);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                $folder = 'tests/Fixtures/Architecture/Compose/development';

                return [new FixtureCase(
                    'names workers with a missing or incomplete override',
                    ["$folder/compose.yaml", "$folder/compose.override.yaml"],
                    ['copies', 'checks'],
                )];
            }
        };
    }
}
