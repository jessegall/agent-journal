<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Processes;

use App\Deprecated\Bus\Contracts\CommandClassifier;
use App\Deprecated\Processes\Dtos\ExecutionContext;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Shell\Dtos\Classification;
use App\Deprecated\Shell\Enums\ShellClass;
use App\Deprecated\Shell\Enums\ShellType;
use App\Deprecated\Shell\PackageScriptFinder;
use App\Deprecated\Support\Syntax\TreeParser;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A composer or npm script is classified by what its body runs, never by its name.
 */
#[TestsMachinery(PackageScriptFinder::class)]
final class PackageScriptFinderTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_composer_lint_is_the_pint_fix_as_tests_and_validations_with_edit(): void
    {
        $classification = $this->classify('composer lint', base_path());

        $this->assertSame(
            [ShellClass::Read, ShellClass::Edit, ShellClass::Verification],
            $classification->requiredClasses()->classes,
        );
        $this->assertSame(ShellType::Verification, $classification->segments[0]->purpose);
    }

    public function test_the_inside_test_chain_joins_every_child_with_its_contract(): void
    {
        $classification = $this->classify('composer test:inside', base_path());

        $this->assertTrue($classification->isKnown());
        $this->assertTrue($classification->requiredClasses()->contains(ShellClass::Verification));
        $this->assertTrue($classification->requiredClasses()->contains(ShellClass::Delete));
        $this->assertCount(7, $classification->segments[0]->contracts);
        $this->assertStringContainsString(
            'script:composer.json#test:inside@',
            $classification->facts()[0]->origin->reference(),
        );
    }

    public function test_a_script_named_validation_that_deletes_is_a_delete_and_no_validation(): void
    {
        $root = $this->project(['check' => 'rm -rf build']);

        $classification = $this->classify('npm run check', $root);

        $this->assertSame([ShellClass::Delete], $classification->requiredClasses()->classes);
        $this->assertSame(ShellType::Ordinary, $classification->segments[0]->purpose);
    }

    public function test_a_changed_body_gives_a_new_digest(): void
    {
        $before = $this->app->make(PackageScriptFinder::class)->bodyOf(
            'npm',
            'check',
            $this->project(['check' => 'vp check']),
        )[0]->binding->digest;
        $after = $this->app->make(PackageScriptFinder::class)->bodyOf(
            'npm',
            'check',
            $this->project(['check' => 'vp check --fix']),
        )[0]->binding->digest;

        $this->assertNotSame($before, $after);
    }

    public function test_a_script_binds_to_the_package_of_the_subfolder_it_runs_in(): void
    {
        $root = $this->project(['check' => 'rm -rf build']);
        $site = $this->subfolder($root, 'site', ['check' => 'vp check']);
        $documentation = $this->subfolder($root, 'docs', ['check' => 'rm -rf public']);

        $this->assertSame(
            [ShellType::Verification, ShellType::Ordinary, [ShellClass::Delete]],
            [
                $this->classifyIn('npm run check', $root, $site)->segments[0]->purpose,
                $this->classifyIn('npm run check', $root, $documentation)->segments[0]->purpose,
                $this->classifyIn('npm run check', $root, "{$documentation}/nested")->requiredClasses()->classes,
            ],
        );
    }

    /**
     * @param  array<string, string>  $scripts
     */
    private function subfolder(string $root, string $name, array $scripts): string
    {
        $folder = "{$root}/{$name}";
        @mkdir("{$folder}/nested", recursive: true);
        file_put_contents("{$folder}/package.json", json_encode(['scripts' => $scripts], JSON_THROW_ON_ERROR));

        return $folder;
    }

    private function classifyIn(string $line, string $root, string $folder): Classification
    {
        $tree = $this->app->make(TreeParser::class)->parse($line, ShellDialect::Bash);

        return $this->app->make(CommandClassifier::class)->classify(
            $tree,
            new ExecutionContext(ShellDialect::Bash, $folder, $root),
        );
    }

    /**
     * @param  array<string, string>  $scripts
     */
    private function project(array $scripts): string
    {
        $root = sys_get_temp_dir().'/package-scripts-'.md5(json_encode($scripts, JSON_THROW_ON_ERROR));
        @mkdir($root);
        file_put_contents("{$root}/package.json", json_encode(['scripts' => $scripts], JSON_THROW_ON_ERROR));

        return $root;
    }

    private function classify(string $line, string $root): Classification
    {
        $tree = $this->app->make(TreeParser::class)->parse($line, ShellDialect::Bash);

        return $this->app->make(CommandClassifier::class)->classify(
            $tree,
            new ExecutionContext(ShellDialect::Bash, $root, $root),
        );
    }
}
