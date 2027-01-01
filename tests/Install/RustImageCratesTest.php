<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Holds what each build of the Rust programs copies beside what its crates depend on and include.
 */
#[TestSubject('.docker/hooks/Dockerfile')]
final class RustImageCratesTest extends EngineTestCase
{
    public function test_the_workspace_stage_holds_the_manifest_of_every_member(): void
    {
        $copied = $this->sourcesOf('workspace');

        foreach ($this->members() as $member) {
            $this->assertContains("rust/{$member}/Cargo.toml", $copied);
        }
    }

    #[TestWith(['build'], 'the programs')]
    #[TestWith(['viewer-build'], 'the artifact viewer')]
    public function test_a_build_copies_exactly_the_crates_it_needs(string $stage): void
    {
        $needed = $this->cratesOf($this->packagesOf($stage));
        $copied = [];

        foreach ($this->sourcesOf($stage) as $source) {
            if (preg_match('~^rust/([\w-]+)$~', $source, $crate) === 1) {
                $copied[] = $crate[1];
            }
        }

        sort($copied);

        $this->assertSame($needed, $copied);
    }

    #[TestWith(['build'], 'the programs')]
    #[TestWith(['viewer-build'], 'the artifact viewer')]
    public function test_a_build_copies_every_file_of_the_journal_its_crates_include(string $stage): void
    {
        $copied = $this->sourcesOf($stage);
        $missing = [];

        foreach ($this->cratesOf($this->packagesOf($stage)) as $crate) {
            foreach ($this->includedBy($crate) as $file) {
                if (array_intersect([$file, dirname($file)], $copied) === []) {
                    $missing[] = $file;
                }
            }
        }

        $this->assertSame([], $missing);
    }

    /**
     * The update works the digest out from the whole release, and the build from the files its stage holds.
     */
    #[TestWith(['build', ['hooks', 'file-edits', 'connections', 'files']], 'the programs')]
    #[TestWith(['viewer-build', ['artifact-viewer']], 'the artifact viewer')]
    #[TestWith(['message-center-build', ['message-center']], 'the message center')]
    public function test_a_build_holds_every_file_the_digest_of_its_programs_goes_by(string $stage, array $crates): void
    {
        $copied = $this->sourcesOf($stage);

        foreach ($crates as $crate) {
            $sources = Process::run(['sh', base_path('rust/sources.sh'), $crate, 'files'])->throw()->output();

            foreach (explode("\n", trim($sources)) as $file) {
                $folders = [$file, dirname($file), implode('/', array_slice(explode('/', $file), 0, 2))];

                $this->assertNotSame([], array_intersect($folders, $copied), "{$stage} does not copy {$file}");
            }
        }
    }

    public function test_the_image_names_no_frontend_and_every_image_it_starts_from_has_a_digest(): void
    {
        $dockerfile = File::get(base_path('.docker/hooks/Dockerfile'));

        preg_match_all('~^FROM (\S+)~m', $dockerfile, $from);
        $images = array_diff($from[1], array_keys($this->stages()));

        $this->assertStringNotContainsString('# syntax=', $dockerfile);
        $this->assertNotEmpty($images);
        $this->assertSame([], preg_grep('~@sha256:[0-9a-f]{64}$~', $images, PREG_GREP_INVERT));
    }

    #[TestWith(['build'], 'the programs')]
    #[TestWith(['viewer-build'], 'the artifact viewer')]
    #[TestWith(['message-center-build'], 'the message center')]
    public function test_a_build_gives_the_sources_the_time_of_now_so_no_program_of_an_earlier_release_stays(string $stage): void
    {
        $body = $this->stages()[$stage][1];

        $this->assertStringContainsString('target=/target', $body);
        $this->assertMatchesRegularExpression('~find /journal -type f -exec touch \{\} \+ .*?cargo build~s', $body);
    }

    #[TestWith(['build'], 'the programs')]
    #[TestWith(['viewer-build'], 'the artifact viewer')]
    #[TestWith(['message-center-build'], 'the message center')]
    public function test_a_build_runs_without_a_network_on_crates_fetched_before_it(string $stage): void
    {
        $body = $this->stages()[$stage][1];

        $this->assertStringContainsString('cargo fetch --locked', $this->stages()['crates'][1]);
        $this->assertStringContainsString('RUN --network=none ', $body);
        $this->assertSame(substr_count($body, 'cargo build'), substr_count($body, '--frozen'));
        $this->assertStringNotContainsString('/usr/local/cargo/registry', $body);
    }

    /**
     * The folders of the members of the workspace.
     *
     * @return list<string>
     */
    private function members(): array
    {
        preg_match('~^members = \[(.*)\]$~m', File::get(base_path('rust/Cargo.toml')), $members);
        preg_match_all('~"([\w-]+)"~', $members[1], $names);

        return $names[1];
    }

    /**
     * The crates of the workspace the packages are built from, themselves included.
     *
     * @param  list<string>  $packages
     * @return list<string>
     */
    private function cratesOf(array $packages): array
    {
        $folders = [];

        foreach ($this->members() as $member) {
            preg_match('~^name = "([\w-]+)"~m', File::get(base_path("rust/{$member}/Cargo.toml")), $name);
            $folders[$name[1]] = $member;
        }

        $waiting = array_map(static fn (string $package): string => $folders[$package], $packages);
        $needed = [];

        while (($crate = array_pop($waiting)) !== null) {
            if (in_array($crate, $needed, true)) {
                continue;
            }

            $needed[] = $crate;
            $waiting = [...$waiting, ...$this->dependenciesOf($crate)];
        }

        sort($needed);

        return $needed;
    }

    /**
     * The crates of the workspace the crate is built with, without those only its tests take.
     *
     * @return list<string>
     */
    private function dependenciesOf(string $crate): array
    {
        $found = [];

        foreach (preg_split('~^(?=\[)~m', File::get(base_path("rust/{$crate}/Cargo.toml"))) ?: [] as $section) {
            if (str_starts_with($section, '[dev-dependencies')) {
                continue;
            }

            preg_match_all('~\bpath = "\.\./([\w-]+)"~', $section, $paths);
            $found = [...$found, ...$paths[1]];
        }

        return $found;
    }

    /**
     * The files outside the workspace the program of the crate is compiled with.
     *
     * @return list<string>
     */
    private function includedBy(string $crate): array
    {
        $files = [];

        foreach (File::allFiles(base_path("rust/{$crate}/src")) as $source) {
            if (str_contains($source->getRelativePathname(), 'tests')) {
                continue;
            }

            preg_match_all('~include_(?:str|bytes)!\("(?:\.\./)+(resources/[^"]+)"\)~', $source->getContents(), $found);
            $files = [...$files, ...$found[1]];
        }

        return $files;
    }

    /**
     * The packages the stage has cargo build.
     *
     * @return list<string>
     */
    private function packagesOf(string $stage): array
    {
        preg_match_all('~--package ([\w-]+)~', $this->stages()[$stage][1], $packages);

        $this->assertNotEmpty($packages[1]);

        return $packages[1];
    }

    /**
     * What the stage copies from the journal, with what the stages it starts from copy.
     *
     * @return list<string>
     */
    private function sourcesOf(string $stage): array
    {
        [$base, $body] = $this->stages()[$stage];

        preg_match_all('~^COPY (?!--)(.+)$~m', $body, $copies);

        $sources = isset($this->stages()[$base]) ? $this->sourcesOf($base) : [];

        foreach ($copies[1] as $copy) {
            $words = preg_split('~\s+~', trim($copy)) ?: [];
            $sources = [...$sources, ...array_slice($words, 0, -1)];
        }

        return $sources;
    }

    /**
     * Each named stage of the Dockerfile with what it starts from and its lines.
     *
     * @return array<string, array{string, string}>
     */
    private function stages(): array
    {
        $stages = [];

        foreach (preg_split('~^(?=FROM )~m', File::get(base_path('.docker/hooks/Dockerfile'))) ?: [] as $block) {
            if (preg_match('~^FROM (\S+) AS ([a-z-]+)~', $block, $named) === 1) {
                $stages[$named[2]] = [$named[1], $block];
            }
        }

        return $stages;
    }
}
