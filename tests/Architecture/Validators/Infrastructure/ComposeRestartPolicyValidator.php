<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use Symfony\Component\Yaml\Yaml;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Every service of the journal comes back by itself after a crash or a reboot, unless someone stopped it on purpose:
 * each one says restart: unless-stopped, in compose.yaml or, for a development service, in compose.override.yaml. A
 * file keeps each service as "file<TAB>service<TAB>1 or 0 for whether it says so"; the services without it are the
 * findings.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ComposeRestartPolicyValidator extends ArchitectureValidator
{
    private const string RESTART_POLICY = 'unless-stopped';

    private const string INSTALLED = 'compose.yaml';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'compose-restart-policy:1';
    }

    /**
     * @return non-empty-list<string>
     */
    public function fileNames(): array
    {
        return ['compose.yaml', 'compose.override.yaml'];
    }

    /**
     * @return list<string>
     */
    public function paths(): array
    {
        return [base_path('compose.yaml'), base_path('compose.override.yaml')];
    }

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

    public function message(): string
    {
        return 'Give every service restart: unless-stopped.';
    }

    /**
     * @return array{string, string, string}
     */
    private static function splitService(string $service): array
    {
        [$file, $name, $hasPolicy] = explode("\t", $service);

        return [$file, $name, $hasPolicy];
    }

    /**
     * @param  array{string, string, string}  $service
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
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a service without the policy is caught', ['tests/Deprecated/Fixtures/Architecture/Compose/missing-restart.yaml'], ['queue', 'vite'])];
            }

            public function test_every_service_restarts_unless_it_was_stopped(): void
            {
                $this->assertNoResults(ArchitectureTester::findingsOf(ComposeRestartPolicyValidator::class));
            }

            public function test_a_service_without_the_policy_is_caught(): void
            {
                $fixture = base_path('tests/Deprecated/Fixtures/Architecture/Compose/missing-restart.yaml');
                $services = ArchitectureTester::findings(ComposeRestartPolicyValidator::class, [$fixture]);
                $without = array_filter($services, fn (string $service) => str_ends_with($service, "\t0"));

                $this->assertSame(['queue', 'vite'], array_values(array_map($this->nameOf(...), $without)));
            }

            private function nameOf(string $service): string
            {
                return explode("\t", $service)[1];
            }
        };
    }
}
