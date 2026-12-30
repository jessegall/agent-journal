<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Scripts;

use Illuminate\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The script that runs a check, for real with a checker that only prints.
 */
#[TestSubject('domain/Plugins/resources/checker/check.sh')]
final class CheckScriptTest extends EngineTestCase
{
    private const string SCRIPT = 'domain/Plugins/resources/checker/check.sh';

    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/check-'.Str::random(8);

        File::ensureDirectoryExists($this->folder);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    #[TestWith([0, true])]
    #[TestWith([3, true])]
    #[TestWith([2, false])]
    public function test_the_report_of_a_whole_check_is_printed_and_stays_when_it_is_one(int $exit, bool $stays): void
    {
        $result = $this->resultOf("printf report\nexit {$exit}");

        $this->assertSame('report', $result->output());
        $this->assertSame($exit, $result->exitCode());
        $this->assertSame($stays, File::exists("{$this->folder}/report.json"));
    }

    public function test_an_earlier_report_stays_when_a_check_fails(): void
    {
        File::put("{$this->folder}/report.json", 'earlier');

        $this->resultOf('exit 2');

        $this->assertSame(['report.json'], array_values(array_diff(scandir($this->folder), [
            '.',
            '..',
            'commandments',
        ])));

        $this->assertSame('earlier', File::get("{$this->folder}/report.json"));
    }

    /**
     * How the script ended with a checker that runs the lines.
     */
    private function resultOf(string $checker): ProcessResult
    {
        File::put("{$this->folder}/commandments", "#!/bin/sh\n{$checker}\n");

        File::chmod("{$this->folder}/commandments", 0755);

        return Process::env([
            'PATH' => $this->folder.':'.getenv('PATH'),
            'FOLDER' => $this->folder,
            'REPORT' => "{$this->folder}/report.json",
        ])->run(['sh', base_path(self::SCRIPT)]);
    }
}
