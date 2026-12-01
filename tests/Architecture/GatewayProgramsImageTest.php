<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Illuminate\Support\Facades\File;

/**
 * The app, the development container and the share service each carry the pinned gateway programs, so the setup check
 * and the login of a gateway run wherever the journal runs; each program is copied from its own stage, ahead of the
 * code, so a code change leaves that layer cached.
 */
final class GatewayProgramsImageTest extends TestCase
{
    private const array TARGETS = ['app', 'development', 'share'];

    private const array PROGRAMS = ['/opt/sharing/bin/tunler', '/opt/sharing/bin/ngrok'];

    private const string STAGE = '~^FROM\s+(\S+)\s+AS\s+(\S+)~i';

    private const string WHOLE_CHECKOUT_COPY = '~^COPY\s+(?:--\S+\s+)*\.\/?\s+\S+~';

    public function test_every_image_the_journal_runs_in_carries_the_gateway_programs_ahead_of_the_code(): void
    {
        $this->assertNoResults($this->faultsIn(base_path('.docker/app/Dockerfile')));
    }

    public function test_programs_copied_into_the_share_service_alone_or_after_the_code_are_caught(): void
    {
        $faults = $this->faultsIn(base_path('tests/Fixtures/Architecture/Dockerfiles/gateways-in-share-only.Dockerfile'));

        $this->assertCount(5, $faults);
    }

    /**
     * @return list<string>
     */
    private function faultsIn(string $dockerfile): array
    {
        $stages = $this->stagesOf($dockerfile);
        $faults = [];

        foreach (self::TARGETS as $target) {
            foreach (self::PROGRAMS as $program) {
                $faults[] = $this->faultOf($stages, $target, $program);
            }
        }

        return array_values(array_filter($faults));
    }

    /**
     * Why the target does not carry the program ahead of the code; none when it does.
     *
     * @param  array<string, array{parent: string, lines: list<string>}>  $stages
     */
    private function faultOf(array $stages, string $target, string $program): string|null
    {
        $stage = $target;

        while (array_key_exists($stage, $stages)) {
            $hasCode = false;

            foreach ($stages[$stage]['lines'] as $line) {
                $hasCode = $hasCode || preg_match(self::WHOLE_CHECKOUT_COPY, $line) === 1;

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
    private function stagesOf(string $dockerfile): array
    {
        $parents = [];
        $lines = [];
        $current = null;

        foreach (explode("\n", File::get($dockerfile)) as $text) {
            $line = trim($text);

            if (preg_match(self::STAGE, $line, $stage) === 1) {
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
}
