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
 * The rootless agent daemon's user gets enough subordinate ids for a project's own rootless Docker to start inside it:
 * the image's own 65536 are one engine's worth, and the nested one then fails to map its users. The fault is a compose
 * file whose agent-docker mounts no id range of the journal's own, or a range file that gives fewer than 262144 ids.
 *
 * @extends CodeValidator<string>
 */
final readonly class ComposeAgentDaemonIdRangeValidator extends CodeValidator
{
    /**
     * The nested ids.
     */
    private const int NESTED_IDS = 262144;

    /**
     * The range mounts.
     */
    private const array RANGE_MOUNTS = [
        './.docker/agent/subuid:/etc/subuid:ro',
        './.docker/agent/subgid:/etc/subgid:ro',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'compose-agent-daemon-id-range:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            'compose.yaml',
            'subuid',
            'subgid',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('compose.yaml'),
            base_path('.docker/agent/subuid'),
            base_path('.docker/agent/subgid'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (str_contains($file->code, 'services:')) {
            return self::missingMountsOf($file);
        }

        return self::shortRangesOf($file);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Give the rootless agent daemon at least 262144 ids: mount .docker/agent/subuid and subgid in compose.yaml.';
    }

    /**
     * The range mounts agent-docker lacks in the compose file.
     *
     * @param  ParsedFile  $file
     * @return list<string>
     */
    private static function missingMountsOf(ParsedFile $file): array
    {
        /** @var array{services: array<string, array{volumes?: list<string>}>} $compose */
        $compose = Yaml::parse($file->code);
        $volumes = $compose['services']['agent-docker']['volumes'] ?? [];
        $missing = array_diff(self::RANGE_MOUNTS, $volumes);

        return array_values(array_map(static fn (string $mount): string => "agent-docker does not mount {$mount}", $missing));
    }

    /**
     * The lines of a range file that give the rootless user fewer ids than a nested Docker needs.
     *
     * @param  ParsedFile  $file
     * @return list<string>
     */
    private static function shortRangesOf(ParsedFile $file): array
    {
        $short = [];

        foreach (array_filter(explode("\n", $file->code)) as $line) {
            $count = (int) (explode(':', $line)[2] ?? 0);

            if ($count < self::NESTED_IDS) {
                $short[] = "{$line} gives fewer than ".self::NESTED_IDS.' ids';
            }
        }

        return $short;
    }

    // ----------[ Tests ]----------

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
                return [
                    new FixtureCase('an agent daemon on the image ids is caught', ['tests/Fixtures/Architecture/Compose/agent-daemon-image-ids.yaml'], [
                        'agent-docker does not mount ./.docker/agent/subuid:/etc/subuid:ro',
                        'agent-docker does not mount ./.docker/agent/subgid:/etc/subgid:ro',
                    ]),
                    new FixtureCase('a range of one engine is caught', ['tests/Fixtures/Architecture/Compose/subuid'], ['rootless:100000:65536 gives fewer than 262144 ids']),
                ];
            }
        };
    }
}
