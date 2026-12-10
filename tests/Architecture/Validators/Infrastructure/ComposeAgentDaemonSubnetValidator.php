<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use Symfony\Component\Yaml\Yaml;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The agent daemon hands each session network a small subnet from an address range of its own, so many sessions can
 * live at once; Docker's default ranges run out after about 30 networks and every start after that fails. The fault is
 * a compose file whose agent-docker command names no --default-address-pool.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ComposeAgentDaemonSubnetValidator extends ArchitectureValidator
{
    private const string SUBNETS_FLAG = '--default-address-pool=';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'compose-agent-daemon-subnets:1';
    }

    public function fileNames(): array
    {
        return ['compose.yaml'];
    }

    public function paths(): array
    {
        return [base_path('compose.yaml')];
    }

    public function collect(ParsedFile $file): array
    {
        /** @var array{services: array<string, array{command?: list<string>}>} $compose */
        $compose = Yaml::parse($file->code);
        $command = $compose['services']['agent-docker']['command'] ?? [];
        $ranges = array_filter($command, fn (string $piece) => str_starts_with($piece, self::SUBNETS_FLAG));

        return $ranges === [] ? ['agent-docker names no address range of its own'] : [];
    }

    public function message(): string
    {
        return 'Give the agent daemon its own --default-address-pool in compose.yaml.';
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
                return [new FixtureCase('an agent daemon on the default ranges is caught', ['tests/Deprecated/Fixtures/Architecture/Compose/agent-daemon-default-subnets.yaml'], ['agent-docker names no address range of its own'])];
            }
        };
    }
}
