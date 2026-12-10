<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The app, the development container and the share service each carry the pinned gateway programs, so the setup check
 * and the login of a gateway run wherever the journal runs; each program is copied from its own stage, ahead of the
 * code, so a code change leaves that layer cached. Each fault says which target lacks which program.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class GatewayProgramsImageValidator extends ArchitectureValidator
{
    private const array TARGETS = ['app', 'development', 'share'];

    private const array PROGRAMS = ['/opt/sharing/bin/tunler', '/opt/sharing/bin/ngrok'];

    private const string STAGE = '~^FROM\s+(\S+)\s+AS\s+(\S+)~i';

    private const string WHOLE_CHECKOUT_COPY = '~^COPY\s+(?:--\S+\s+)*\.\/?\s+\S+~';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'gateway-programs-image:1';
    }

    /**
     * @return non-empty-list<string>
     */
    public function fileNames(): array
    {
        return ['Dockerfile', '*.Dockerfile'];
    }

    /**
     * @return list<string>
     */
    public function paths(): array
    {
        return [base_path('.docker/app/Dockerfile')];
    }

    public function collect(ParsedFile $file): array
    {
        $stages = self::stagesOf($file->code);
        $faults = [];

        foreach (self::TARGETS as $target) {
            foreach (self::PROGRAMS as $program) {
                $faults[] = self::faultOf($stages, $target, $program);
            }
        }

        return array_values(array_filter($faults));
    }

    public function message(): string
    {
        return 'Copy each gateway program from its own stage into every image, ahead of the code.';
    }

    /**
     * Why the target does not carry the program ahead of the code; none when it does.
     *
     * @param  array<string, array{parent: string, lines: list<string>}>  $stages
     */
    private static function faultOf(array $stages, string $target, string $program): string|null
    {
        $stage = $target;

        while (array_key_exists($stage, $stages)) {
            $hasCode = false;

            foreach ($stages[$stage]['lines'] as $line) {
                $hasCode = $hasCode || self::regexMatch(self::WHOLE_CHECKOUT_COPY, $line) === 1;

                if (str_starts_with($line, 'COPY --from=') && str_ends_with($line, " {$program}")) {
                    return $hasCode ? "{$target}: {$program} is copied after the code" : null;
                }
            }

            $stage = $stages[$stage]['parent'];
        }

        return "{$target}: {$program} is missing";
    }

    /**
     * Each stage by its name: the stage or image it builds on and its instruction lines.
     *
     * @return array<string, array{parent: string, lines: list<string>}>
     */
    private static function stagesOf(string $dockerfile): array
    {
        $parents = [];
        $lines = [];
        $current = null;

        foreach (explode("\n", $dockerfile) as $text) {
            $line = trim($text);

            if (self::regexMatch(self::STAGE, $line, $stage) === 1) {
                $current = $stage[2];
                $parents[$current] = $stage[1];
                $lines[$current] = [];

                continue;
            }

            if ($current !== null && $line !== '' && ! str_starts_with($line, '#')) {
                $lines[$current][] = $line;
            }
        }

        $stages = [];

        foreach ($parents as $name => $parent) {
            $stages[$name] = ['parent' => $parent, 'lines' => $lines[$name]];
        }

        return $stages;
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
                return [new FixtureCase('programs copied into the share service alone or after the code are caught', ['tests/Deprecated/Fixtures/Architecture/Dockerfiles/gateways-in-share-only.Dockerfile'], ['app: /opt/sharing/bin/tunler is copied after the code', 'app: /opt/sharing/bin/ngrok is missing', 'development: /opt/sharing/bin/tunler is copied after the code', 'development: /opt/sharing/bin/ngrok is missing', 'share: /opt/sharing/bin/tunler is copied after the code'])];
            }
        };
    }
}
