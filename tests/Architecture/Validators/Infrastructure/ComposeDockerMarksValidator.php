<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use Override;
use Symfony\Component\Yaml\Yaml;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\HeldServiceList;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every service of the journal's Compose files caps its log and carries the label of its installation. Each fault is "<service>: <what it lacks>".
 *
 * @extends CodeValidator<string>
 */
final readonly class ComposeDockerMarksValidator extends CodeValidator
{
    private const string INSTALLED = 'compose.yaml';

    private const string LABEL = 'journal.installation';

    private const array CAP = [
        'driver' => 'local',
        'options' => ['max-size' => '10m', 'max-file' => '3'],
    ];

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'compose-docker-marks:1';
    }

    #[Override]
    public function fileNames(): array
    {
        return ['compose.yaml', 'compose.override.yaml'];
    }

    #[Override]
    public function paths(): array
    {
        return [base_path('compose.yaml'), base_path('compose.override.yaml')];
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        /**
         * @var array{services: array<string, array<string, mixed>>} $compose
         */
        $compose = Yaml::parse($file->code, Yaml::PARSE_CUSTOM_TAGS);
        $fileName = basename($file->path);
        $services = [];

        foreach ($compose['services'] as $name => $service) {
            $hasCap = ($service['logging'] ?? null) === self::CAP ? '1' : '0';
            $hasLabel = isset($service['labels'][self::LABEL]) ? '1' : '0';

            $services[] = "{$fileName}\t{$name}\t{$hasCap}\t{$hasLabel}";
        }

        return $services;
    }

    /**
     * The services of compose.yaml and those of the override alone that lack a mark.
     *
     * @param  array<string, list<string>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $services = array_map(static fn (string $fact): array => explode("\t", $fact), array_merge([], ...array_values($facts)));
        $installed = [];

        foreach ($services as [$file, $name]) {
            if ($file === self::INSTALLED) {
                $installed[$name] = true;
            }
        }

        $faults = [];

        foreach ($services as [$file, $name, $hasCap, $hasLabel]) {
            $isOwn = $file === self::INSTALLED || ! array_key_exists($name, $installed);

            if (! $isOwn || in_array($name, HeldServiceList::SERVICES, true)) {
                continue;
            }

            if ($hasCap === '0') {
                $faults[] = "{$name}: has no log cap";
            }

            if ($hasLabel === '0') {
                $faults[] = "{$name}: has no installation label";
            }
        }

        return $faults;
    }

    #[Override]
    public function message(): string
    {
        return 'Give the service logging: *logs and the labels of *installation.';
    }

    // ----------[ Tests ]----------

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
                    new FixtureCase('a service without the cap or the label is caught', [
                        'tests/Fixtures/Architecture/DockerMarks/compose.yaml',
                    ], [
                        'queue: has no log cap',
                        'vite: has no installation label',
                    ]),
                ];
            }
        };
    }
}
