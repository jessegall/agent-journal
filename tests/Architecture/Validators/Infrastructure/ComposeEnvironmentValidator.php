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
 * Every service that runs the application image gets the journal's one shared environment, so a step the queue or the
 * ticker runs knows the same settings as the web app. Each fault is the service's name.
 *
 * @extends CodeValidator<string>
 */
final readonly class ComposeEnvironmentValidator extends CodeValidator
{
    /**
     * The application image.
     */
    private const string APPLICATION_IMAGE = '${COMPOSE_PROJECT_NAME}-app';

    /**
     * The shared environment.
     */
    private const string SHARED_ENVIRONMENT = 'x-journal-environment';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'compose-environment:1';
    }

    /**
     * @return non-empty-list<string>
     */
    #[Override]
    public function fileNames(): array
    {
        return ['compose.yaml'];
    }

    /**
     * @return list<string>
     */
    #[Override]
    public function paths(): array
    {
        return [base_path('compose.yaml')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        /** @var array<string, mixed> $compose */
        $compose = Yaml::parse($file->code);
        $shared = $compose[self::SHARED_ENVIRONMENT] ?? [];
        $services = $compose['services'];
        $faults = [];

        foreach ($services as $name => $service) {
            if (($service['image'] ?? null) === self::APPLICATION_IMAGE && ! self::holdsAll($service, $shared)) {
                $faults[] = $name;
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Give every service on the application image the journal\'s shared environment.';
    }

    /**
     * Whether the service's environment holds every shared value, perhaps with values of its own beside them.
     *
     * @param  array<string, mixed>  $service
     * @param  array<string, string>  $shared
     * @return bool
     */
    private static function holdsAll(array $service, array $shared): bool
    {
        $environment = $service['environment'] ?? [];

        return is_array($environment) && array_diff_assoc($shared, $environment) === [];
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                return [
                    new FixtureCase('a service without the shared environment is caught', ['tests/Fixtures/Architecture/Compose/missing-environment.yaml'], [
                        'queue',
                    ]),
                ];
            }
        };
    }
}
