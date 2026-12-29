<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Validators\Architecture\FileFunctionValidator;
use Tests\Architecture\Validators\Architecture\StaticCacheScan;
use Tests\Architecture\Validators\Models\GrowingTableValidator;
use Tests\Architecture\Validators\Wording\NameGrammarValidator;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\TimeLimits\TimeLimit;

#[TestSubject('tests/bin/extension.php')]
final class ExtensionCheckTest extends EngineTestCase
{
    #[TimeLimit(seconds: 120, reason: 'It runs the checker, type systems and the fixture’s own test suites.')]
    public function test_the_example_extension_passes_its_own_checks(): void
    {
        $path = base_path('tests/Fixtures/Packages/test-extension');
        $types = resource_path('js/generated/types/testextension');

        if (! File::exists($types.'/index.ts')) {
            $this->beforeApplicationDestroyed(static fn () => File::delete($types.'/index.ts'));
        }

        $check = Process::timeout(115)->path(base_path())->run([
            PHP_BINARY,
            'tests/bin/extension.php',
            'check',
            'journal/test-extension',
            '--path='.$path,
        ]);

        $output = $check->output();
        $this->assertTrue($check->successful(), $output."\n".$check->errorOutput());
        $this->assertMatchesRegularExpression('/Judged [1-9][0-9]* extension files\./', $output);
        $this->assertStringContainsString("from '../core'", File::get($types.'/index.ts'));

        foreach (['Layout', 'PHP types', 'Architecture', 'Screen types', 'Frontend tests', 'PHP tests'] as $step) {
            $this->assertStringContainsString($step.' · Passed', $output);
        }
    }

    #[TimeLimit(seconds: 30, reason: 'It selects applicable code rules and judges one package source file.')]
    public function test_architecture_judges_the_selected_package_and_ignores_its_neighbor(): void
    {
        $root = sys_get_temp_dir().'/extension-scope-'.Str::random(8);
        $folder = $root.'/chosen';
        $chosen = $folder.'/src/Policies/Chosen.php';
        $neighbor = $root.'/neighbor/src/Neighbor.php';

        File::ensureDirectoryExists(dirname($chosen));
        File::ensureDirectoryExists(dirname($neighbor));

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($root));

        $code = <<<'PHP'
            <?php
            namespace Domain\Chosen;

            #[\Illuminate\Database\Eloquent\Attributes\Table('letters')]
            class Letter {}
            class Desk {}
            class MagicDesk {}
            class LetterPolicy
            {
                public function view(): bool { return true; }
            }
            file_get_contents('note.txt');

            function letterCount(): int
            {
                static $count = 0;

                return ++$count;
            }
            PHP;
        File::put($chosen, $code);
        File::put($neighbor, $code);

        $result = CodeValidatorRegistry::extensionFindings($folder, 'Domain\\Chosen\\', [$chosen, $neighbor]);
        $findings = $result['findings'][FileFunctionValidator::class];

        $this->assertSame(1, $result['files']);
        $this->assertCount(1, $findings);
        $this->assertStringContainsString('Chosen.php', $findings[0]);
        $this->assertStringContainsString('Chosen.php', $result['findings'][StaticCacheScan::class][0]);
        $this->assertCount(1, $result['findings'][GrowingTableValidator::class]);
        $names = implode("\n", $result['findings'][NameGrammarValidator::class]);
        $this->assertStringContainsString('class Desk ', $names);
        $this->assertStringNotContainsString('LetterPolicy::view()', $names);

        $retained = ['Letter' => 'A user wrote it.'];
        $owned = [
            'desk' => 'The name of a screen in this example.',
            'magic' => 'A term that is still refused in names and prose.',
        ];
        $result = CodeValidatorRegistry::extensionFindings(
            $folder,
            'Domain\\Chosen\\',
            [$chosen],
            retainedModels: $retained,
            ownedWords: $owned,
        );

        $names = implode("\n", $result['findings'][NameGrammarValidator::class]);
        $this->assertArrayNotHasKey(GrowingTableValidator::class, $result['findings']);
        $this->assertStringNotContainsString('class Desk ', $names);
        $this->assertStringContainsString('holds the forbidden magic', $names);
    }
}
