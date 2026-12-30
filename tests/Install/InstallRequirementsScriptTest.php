<?php

declare(strict_types=1);

namespace Tests\Install;

use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Process\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The checks the install menu does of a machine: each says itself whether it failed, apart from its words.
 */
#[TestSubject('installer/lib/machine-inspection.sh')]
final class InstallRequirementsScriptTest extends EngineTestCase
{
    /**
     * What stands in for the machine: a Docker without Compose, a port in use and a disk with 4 GB left.
     */
    private const string POOR_MACHINE = <<<'SH'
        docker() { return 1; }
        is_port_taken() { return 0; }
        df() { printf 'Filesystem 1024-blocks Used Available\n/dev/disk 9 5 4194304\n'; }
        SH;

    #[TestWith(['check_version', 'menu.requirement_not_supported'])]
    #[TestWith(['check_address 8080', 'menu.requirement_in_use'])]
    #[TestWith(['check_space', 'menu.requirement_little_space'])]
    public function test_a_check_that_fails_is_marked_so_whatever_its_words_are(string $check, string $key): void
    {
        $texts = tempnam(sys_get_temp_dir(), 'texts');

        file_put_contents($texts, "{$key}\tOther words\n");

        $findings = $this->findingsOf($check, $texts);

        unlink($texts);

        $this->assertSame(['found_version' => 'Other words', 'state_version' => 'failed'], $findings);
    }

    #[TestWith(['find_journal_port() { echo 8080; }; check_address 8080', 'done'])]
    #[TestWith(['find_journal_port() { echo 9090; }; check_address 8080', 'failed'])]
    public function test_an_address_that_an_earlier_journal_holds_is_no_fault(string $check, string $state): void
    {
        $texts = tempnam(sys_get_temp_dir(), 'texts');

        file_put_contents($texts, "menu.requirement_earlier_journal\tEarlier\nmenu.requirement_in_use\tIn use\n");

        $findings = $this->findingsOf($check, $texts);

        unlink($texts);

        $this->assertSame($state, $findings['state_version']);
    }

    /**
     * What the check leaves for the screen on the poor machine, with the words of the file.
     *
     * @param  string  $check
     * @param  string  $texts
     * @return array<string, string>
     */
    private function findingsOf(string $check, string $texts): array
    {
        $script = implode("\n", [
            'set -eu',
            '. resources/terminal/lib/texts.sh',
            '. installer/lib/install-existing.sh',
            '. installer/lib/machine-inspection.sh',
            self::POOR_MACHINE,
            "write_requirement_result \"\$1\" '{}' version \"\$({$check})\"",
        ]);

        $file = tempnam(sys_get_temp_dir(), 'findings');
        $process = new Process(['sh', '-c', $script, 'sh', $file], base_path(), ['JOURNAL_TEXTS' => $texts]);

        $process->mustRun();

        unlink($file);

        return json_decode($process->getOutput(), associative: true, flags: JSON_THROW_ON_ERROR);
    }
}
