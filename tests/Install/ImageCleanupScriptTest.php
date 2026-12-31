<?php

declare(strict_types=1);

namespace Tests\Install;

use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;

/**
 * Covers what the clean-up after an install leaves of Docker's build files.
 */
#[TestSubject('scripts/lib/image-cleanup.sh')]
final class ImageCleanupScriptTest extends EngineTestCase
{
    private const string OLD_LAYERS = 'builder prune -af --filter type=regular --filter until=';

    private RecordedDocker $docker;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = RecordedDocker::fromFiles([]);
        $this->docker->respond(['compose', 'config'], "name: journal\n");
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->docker->stop();

        parent::tearDown();
    }

    public function test_only_old_layers_go_and_the_rest_is_held_under_a_most(): void
    {
        $this->docker->respond(['builder', 'prune', '-af', '--max-used-space', '20GB']);

        $this->assertSame(
            [self::OLD_LAYERS.'2h', 'builder prune -af --max-used-space 20GB'],
            $this->prunesOf('yes'),
        );
    }

    public function test_an_older_docker_keeps_the_most_under_its_other_name(): void
    {
        $this->docker->respond(['builder', 'prune', '-af', '--keep-storage', '20GB']);

        $this->assertContains('builder prune -af --keep-storage 20GB', $this->prunesOf('yes'));
    }

    public function test_beside_other_projects_only_layers_of_over_a_week_go(): void
    {
        $this->assertSame([self::OLD_LAYERS.'168h'], $this->prunesOf('no'));
    }

    public function test_a_disk_still_without_room_loses_every_build_file(): void
    {
        $this->docker->respond(['info', '--format', '{{.DockerRootDir}}'], "{$this->docker->home}\n");
        $this->docker->addExecutable('df', "#!/bin/sh\necho 'Filesystem 1024-blocks Used Available Capacity Mounted on'\necho '/dev/sda1 39000000 38000000 1000000 98% /'\n");

        $this->assertContains('builder prune -af', $this->prunesOf('yes'));
    }

    /**
     * The calls that removed build files.
     *
     * @return list<string>
     */
    private function prunesOf(string $alone): array
    {
        $run = $this->docker->run(base_path('tests/Fixtures/Development/clear-build-files.sh'), [
            'JOURNAL_TEST_SOURCE' => base_path(),
            'ALONE' => $alone,
        ]);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput.$run->output);

        return array_values(preg_grep('/^builder prune/', $this->docker->calls()) ?: []);
    }
}
