<?php

declare(strict_types=1);

namespace Tests\Drivers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('app/Drivers/resources/journal-hook-check.sh')]
final class JournalHookCheckScriptTest extends EngineTestCase
{
    /**
     * The folder that stands first on the PATH, as the image's programs do.
     */
    private string $programs;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->programs = sys_get_temp_dir().'/journal-check-'.Str::random(8);
        File::ensureDirectoryExists($this->programs);
        $this->write('journal-hook', "#!/bin/sh\nexec sh '".base_path('app/Drivers/resources/journal-hook.sh')."' \"\$@\"\n");
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->programs);

        parent::tearDown();
    }

    #[TestWith(['/opt/jq-1.6/jq'], 'jq 1.6')]
    #[TestWith([''], 'newer jq')]
    public function test_it_passes_where_the_relay_runs(string $jq): void
    {
        if ($jq !== '') {
            $this->assertSame('jq-1.6', trim(Process::run([$jq, '--version'])->output()));
            symlink($jq, "{$this->programs}/jq");
        }

        $result = $this->check();

        $this->assertSame(0, $result, 'The sample hook did not come through.');
    }

    public function test_it_fails_where_the_relay_does_not_run(): void
    {
        $this->write('jq', "#!/bin/sh\nexit 3\n");

        $this->assertSame(1, $this->check());
    }

    private function check(): int|null
    {
        return Process::env([
            'PATH' => "{$this->programs}:".getenv('PATH'),
            'JOURNAL_BUNDLE' => resource_path('terminal'),
        ])->run(['sh', base_path('app/Drivers/resources/journal-hook-check.sh')])->exitCode();
    }

    private function write(string $name, string $script): void
    {
        File::put("{$this->programs}/{$name}", $script);
        File::chmod("{$this->programs}/{$name}", 0755);
    }
}
