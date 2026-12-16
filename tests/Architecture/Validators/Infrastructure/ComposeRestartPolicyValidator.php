<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use Override;
use Symfony\Component\Yaml\Yaml;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every service of the journal comes back by itself after a crash or a reboot, unless someone stopped it on purpose:
 * each one says restart: unless-stopped, in compose.yaml or, for a development service, in compose.override.yaml. The
 * services without it are the findings.
 *
 * @extends CodeValidator<string>
 */
final readonly class ComposeRestartPolicyValidator extends CodeValidator
{
    /**
     * The restart policy.
     */
    private const string RESTART_POLICY = 'unless-stopped';

    /**
     * The installed.
     */
    private const string INSTALLED = 'compose.yaml';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'compose-restart-policy:1';
    }

    /**
     * @return non-empty-list<string>
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            'compose.yaml',
            'compose.override.yaml',
        ];
    }

    /**
     * @return list<string>
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('compose.yaml'),
            base_path('compose.override.yaml'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        /** @var array{services: array<string, array<string, mixed>>} $compose */
        $compose = Yaml::parse($file->code, Yaml::PARSE_CUSTOM_TAGS);
        $fileName = basename($file->path);
        $services = [];

        foreach ($compose['services'] as $name => $service) {
            $hasPolicy = ($service['restart'] ?? null) === self::RESTART_POLICY ? '1' : '0';

            $services[] = "{$fileName}\t{$name}\t{$hasPolicy}";
        }

        return $services;
    }

    /**
     * The services of compose.yaml and the development-only services of the override that lack the policy.
     *
     * @param  array<string, list<string>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $services = array_map(self::splitService(...), array_merge([], ...array_values($facts)));
        $installed = array_column(array_filter($services, self::isInstalled(...)), 0, 1);
        $faults = [];

        foreach ($services as [$file, $name, $hasPolicy]) {
            $isCovered = $file === self::INSTALLED || ! array_key_exists($name, $installed);

            if ($isCovered && $hasPolicy === '0') {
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
        return 'Give every service restart: unless-stopped.';
    }

    /**
     * @param  string  $service
     * @return array{string, string, string}
     */
    private static function splitService(string $service): array
    {
        [$file, $name, $hasPolicy] = explode("\t", $service);

        return [
            $file,
            $name,
            $hasPolicy,
        ];
    }

    /**
     * @param  array{string, string, string}  $service
     * @return bool
     */
    private static function isInstalled(array $service): bool
    {
        return $service[0] === self::INSTALLED;
    }

    // ----------[ Tests ]----------

    /**
     * Every service of the journal comes back by itself after a crash or a reboot, unless someone stopped it on purpose:
     * each one says restart: unless-stopped, in compose.yaml or, for a development service, in compose.override.yaml.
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
                    new FixtureCase('a service without the policy is caught', ['tests/Fixtures/Architecture/Compose/missing-restart.yaml'], [
                        'queue',
                        'vite',
                    ]),
                ];
            }

            public function test_every_service_restarts_unless_it_was_stopped(): void
            {
                $this->assertNoResults(CodeValidatorRegistry::findingsOf(ComposeRestartPolicyValidator::class));
            }

            public function test_a_service_without_the_policy_is_caught(): void
            {
                $fixture = base_path('tests/Fixtures/Architecture/Compose/missing-restart.yaml');
                $services = CodeValidatorRegistry::findings(ComposeRestartPolicyValidator::class, [$fixture]);
                $without = array_filter($services, fn (string $service) => str_ends_with($service, "\t0"));

                $this->assertSame(['queue', 'vite'], array_values(array_map($this->nameOf(...), $without)));
            }

            /**
             * @param  string  $service
             * @return string
             */
            private function nameOf(string $service): string
            {
                return explode("\t", $service)[1];
            }
        };
    }
}
