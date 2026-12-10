<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\RefactorToolValidator;
use Tests\Architecture\TestCase;

/**
 * The refactoring tools keep their framework: nothing loose beside tools/refactoring/PHP, every tool final, on
 * RefactorTool and listed by name, every step a RefactorStep, and no tool or step that commits, runs or writes itself.
 */
final class RefactorToolsTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/RefactorToolLayout';

    public function test_every_way_out_of_the_framework_is_found_and_a_kept_step_passes(): void
    {
        $validator = new RefactorToolValidator(base_path(self::FIXTURE));
        $findings = ArchitectureTester::findingsByFile($validator, $this->fixtureFiles());
        $faults = array_merge([], ...array_values($findings));
        $places = array_map(static fn (string $fault) => explode(' ', $fault, 2)[0], $faults);
        sort($places);

        $this->assertSame([
            'PHP/Steps/LooseStep.php:',
            'PHP/Tools/CommittingTool.php:',
            'PHP/Tools/CommittingTool.php:',
            'PHP/Tools/CommittingTool.php:23',
            'PHP/Tools/CommittingTool.php:23',
            'PHP/Tools/UnlistedTool.php:',
            'loose-script.php',
        ], $places);
    }

    public function test_the_refactoring_tools_keep_their_framework(): void
    {
        $findings = ArchitectureTester::findingsInFolders(RefactorToolValidator::class, [base_path('tools/refactoring')]);

        $this->assertNoResults(array_merge([], ...array_values($findings)));
    }

    /**
     * @return list<string>
     */
    private function fixtureFiles(): array
    {
        $folder = base_path(self::FIXTURE.'/tools/refactoring');

        return [
            "{$folder}/loose-script.php",
            "{$folder}/PHP/Tools/UnlistedTool.php",
            "{$folder}/PHP/Tools/CommittingTool.php",
            "{$folder}/PHP/Steps/LooseStep.php",
            "{$folder}/PHP/Steps/KeptStep.php",
        ];
    }
}
