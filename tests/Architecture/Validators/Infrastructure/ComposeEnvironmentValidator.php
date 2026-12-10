<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use Symfony\Component\Yaml\Yaml;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Every service that runs the application image gets the journal's one shared environment, so a step the queue or the
 * ticker runs knows the same settings as the web app. Each fault is the service's name.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ComposeEnvironmentValidator extends ArchitectureValidator
{
    private const string APPLICATION_IMAGE = '${COMPOSE_PROJECT_NAME}-app';

    private const string SHARED_ENVIRONMENT = 'x-journal-environment';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'compose-environment:1';
    }

    /**
     * @return non-empty-list<string>
     */
    public function fileNames(): array
    {
        return ['compose.yaml'];
    }

    /**
     * @return list<string>
     */
    public function paths(): array
    {
        return [base_path('compose.yaml')];
    }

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

    public function message(): string
    {
        return 'Give every service on the application image the journal\'s shared environment.';
    }

    /**
     * Whether the service's environment holds every shared value, perhaps with values of its own beside them.
     *
     * @param  array<string, mixed>  $service
     * @param  array<string, string>  $shared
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
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a service without the shared environment is caught', ['tests/Deprecated/Fixtures/Architecture/Compose/missing-environment.yaml'], ['queue'])];
            }
        };
    }
}
