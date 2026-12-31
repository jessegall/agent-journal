<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Symfony\Component\Yaml\Yaml;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Who may run the workflow that publishes the images, and what it may do.
 */
#[TestSubject('.github/workflows/images.yml')]
final class ImagesWorkflowTest extends EngineTestCase
{
    public function test_only_a_push_to_the_release_branch_that_changes_the_version_runs_it(): void
    {
        $this->assertSame(
            ['push' => ['branches' => ['version-6'], 'paths' => ['installer/images-version.json']]],
            $this->workflow()['on'],
        );
        $this->assertSame(['contents' => 'read'], $this->workflow()['permissions']);
    }

    public function test_every_action_it_uses_is_pinned_to_a_commit(): void
    {
        $uses = array_filter(Arr::pluck(Arr::flatten(Arr::pluck($this->workflow()['jobs'], 'steps'), 1), 'uses'));

        $this->assertNotSame([], $uses);

        foreach ($uses as $action) {
            $this->assertMatchesRegularExpression('/@[0-9a-f]{40}$/', $action);
        }
    }

    public function test_the_build_makes_every_image_the_journal_runs_for_both_processor_types(): void
    {
        $script = (string) file_get_contents(base_path('.github/scripts/build-images.sh'));
        $built = Str::of($script)->matchAll('/^(?:IMAGES=\')?([a-z-]+) \.docker\//m')->sort()->values()->all();

        $this->assertSame(['app', 'artifact-viewer', 'credentials', 'hooks', 'tunnel', 'web'], $built);
        $this->assertSame(
            ['amd64', 'arm64'],
            Arr::pluck($this->workflow()['jobs']['build']['strategy']['matrix']['include'], 'arch'),
        );
        $this->assertStringContainsString('VITE_REVERB_APP_KEY=journal6', $script);
        $this->assertStringContainsString('NGROK_PROGRAM=leave-out', $script);
    }

    public function test_only_the_job_that_publishes_may_write_and_it_seals_the_list_first(): void
    {
        $jobs = $this->workflow()['jobs'];
        $steps = array_map(static fn (array $step): string => ($step['uses'] ?? '').($step['run'] ?? ''), $jobs['seal']['steps']);

        $this->assertSame(['contents' => 'read', 'packages' => 'write'], $jobs['build']['permissions']);
        $this->assertSame(
            ['contents' => 'write', 'id-token' => 'write', 'attestations' => 'write'],
            $jobs['seal']['permissions'],
        );
        $this->assertArrayNotHasKey('permissions', $jobs['version']);

        $sealed = array_key_first(array_filter($steps, static fn (string $step): bool => str_contains($step, 'actions/attest@')));
        $published = array_key_first(array_filter($steps, static fn (string $step): bool => str_contains($step, 'gh release create')));

        $this->assertNotNull($sealed);
        $this->assertGreaterThan($sealed, $published);
    }

    /**
     * @return array<string, mixed>
     */
    private function workflow(): array
    {
        return Yaml::parseFile(base_path('.github/workflows/images.yml'));
    }
}
