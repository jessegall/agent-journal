<?php

declare(strict_types=1);

namespace Tests\Engine\Subjects;

use Illuminate\Filesystem\Filesystem;
use Override;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\Subjects\TestSubjectGuard;

/**
 * Verifies the test subject guard without loading the fixture classes.
 */
final class TestSubjectGuardTest extends TestCase
{
    private Filesystem $files;

    private string $root;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->files = new Filesystem();

        $suffix = bin2hex(random_bytes(6));

        $this->root = sys_get_temp_dir()."/test-subjects-{$suffix}";

        $this->files->ensureDirectoryExists($this->root.'/tests');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->files->deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_an_extension_of_one_domain_needs_no_folder_of_domains(): void
    {
        $this->root = dirname(__DIR__, 3).'/storage/framework/testing/'.basename($this->root);

        $this->write('tests/OnlyTest.php', <<<'PHP'
            <?php
            #[\Tests\Support\Attributes\TestSubject(\App\Commands\Save::class)]
            final class OnlyTest extends \Tests\Support\EngineTestCase {}
            PHP);

        $this->assertSame(0, new TestSubjectGuard($this->root)->verify(isExtension: true));
    }

    public function test_two_classes_naming_one_subject_are_refused_with_both_paths(): void
    {
        $this->write('tests/FirstTest.php', <<<'PHP'
            <?php
            namespace Fixture;
            use App\Commands\Save as Command;
            use Tests\Support\Attributes\TestSubject as Subject;
            use Tests\Support\EngineTestCase;
            #[Subject(Command::class)]
            final class FirstTest extends EngineTestCase {}
            PHP);

        $this->write('tests/Other/SecondTest.php', <<<'PHP'
            <?php
            namespace OtherFixture;
            #[\Tests\Support\Attributes\TestSubject(\App\Commands\Save::class)]
            final class SecondTest extends \Tests\Support\EngineTestCase {}
            PHP);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('App\Commands\Save is named by');
        $this->expectExceptionMessageMatches('/(?=.*FirstTest\.php)(?=.*SecondTest\.php)/s');

        new TestSubjectGuard($this->root)->verify();
    }

    public function test_a_subject_is_tested_once_for_each_set_of_domains_that_is_on(): void
    {
        $mark = '#[\Tests\Support\Attributes\TestSubject(\Domain\Lamps\Lamp::class)]';
        $withChat = '#[\App\Engine\Domains\Attributes\RequiresOptionalDomain(\Domain\Chat\ChatDomain::class)]';

        $this->write('domain/Lamps/tests/LampTest.php', $this->classOf('LampTest', $mark));
        $this->write('domain/Lamps/tests/LampInChatTest.php', $this->classOf('LampInChatTest', $mark, $withChat));
        $this->write('tests/LampOfDomainsTest.php', $this->classOf('LampOfDomainsTest', $mark));

        $this->assertSame(0, new TestSubjectGuard($this->root)->verify());

        $this->write('domain/Lamps/tests/LitInChatTest.php', $this->classOf('LitInChatTest', $withChat, $mark));

        $this->expectExceptionMessageMatches('/(?=.*LampInChatTest\.php)(?=.*LitInChatTest\.php)/s');

        new TestSubjectGuard($this->root)->verify();
    }

    public function test_a_story_needs_no_subject_in_its_own_folder_and_is_refused_elsewhere(): void
    {
        $story = "#[\\Tests\\Support\\Attributes\\Story('a ticket from start to end')]";

        $this->write('tests/Stories/TicketTest.php', $this->classOf('TicketTest', $story));
        $this->write('tests/Stories/RefundTest.php', $this->classOf('RefundTest', $story));

        $this->assertSame(0, new TestSubjectGuard($this->root)->verify());

        $this->write('tests/StrayTest.php', $this->classOf('StrayTest', $story));
        $this->expectExceptionMessage('tests/StrayTest.php (StrayTest): a #[Story] stands in tests/Stories.');

        new TestSubjectGuard($this->root)->verify();
    }

    public function test_an_inherited_feature_without_a_mark_is_refused(): void
    {
        $this->write('tests/Support/FixtureTestCase.php', <<<'PHP'
            <?php
            namespace Fixture;
            use Tests\Support\EngineTestCase;
            abstract class FixtureTestCase extends EngineTestCase {}
            PHP);

        $this->write('tests/FeatureTest.php', <<<'PHP'
            <?php
            namespace Fixture;
            final class FeatureTest extends FixtureTestCase {}
            PHP);

        $this->expectExceptionMessage('tests/FeatureTest.php (Fixture\FeatureTest): missing #[TestSubject].');

        new TestSubjectGuard($this->root)->verify();
    }

    public function test_a_unit_test_needs_no_mark_and_a_walker_is_counted(): void
    {
        $this->write('tests/UnitTest.php', <<<'PHP'
            <?php
            namespace Fixture;
            final class UnitTest extends \PHPUnit\Framework\TestCase
            {
                /* The declaration can be read even though this body cannot be parsed. */
                !!!
            }
            PHP);

        $this->write('tests/WalkTest.php', <<<'PHP'
            <?php
            namespace Fixture;
            #[\Tests\Support\Attributes\WalkerTest]
            final class WalkTest extends \Tests\Support\EngineTestCase {}
            PHP);

        $this->assertSame(1, new TestSubjectGuard($this->root)->verify());
    }

    public function test_a_missing_script_subject_is_reported_with_its_path(): void
    {
        $this->write('tests/ScriptTest.php', <<<'PHP'
            <?php
            #[\Tests\Support\Attributes\TestSubject('resources/run.sh')]
            final class ScriptTest extends \Tests\Support\EngineTestCase {}
            PHP);

        $this->expectExceptionMessage('invalid #[TestSubject] resources/run.sh');

        new TestSubjectGuard($this->root)->verify();
    }

    public function test_two_classes_cannot_name_the_same_script(): void
    {
        $this->write('resources/run.sh', '#!/bin/sh');

        foreach (['FirstTest', 'SecondTest'] as $name) {
            $source = <<<PHP
                <?php
                #[\Tests\Support\Attributes\TestSubject('resources/run.sh')]
                final class {$name} extends \Tests\Support\EngineTestCase {}
                PHP;

            $this->write("tests/{$name}.php", $source);
        }

        $this->expectExceptionMessage('resources/run.sh is named by');

        new TestSubjectGuard($this->root)->verify();
    }

    public function test_a_selected_test_checks_other_classes_in_its_subjects_domain(): void
    {
        $path = 'domain/Lamps/tests/SelectedLampTest.php';
        $mark = '#[\\Tests\\Support\\Attributes\\TestSubject(\\Domain\\Lamps\\Lamp::class)]';

        $this->write($path, $this->classOf('SelectedLampTest', $mark));
        $this->write('domain/Lamps/tests/OtherLampTest.php', $this->classOf('OtherLampTest', $mark));

        require $this->root.'/'.$path;

        $this->expectExceptionMessageMatches('/(?=.*SelectedLampTest\.php)(?=.*OtherLampTest\.php)/s');

        new TestSubjectGuard($this->root)->verifySelected([\SelectedLampTest::class => $this->root.'/'.$path]);
    }

    public function test_a_whole_run_checks_duplicates_in_domains_outside_the_selected_run(): void
    {
        $path = 'domain/Lamps/tests/OnlyLampTest.php';
        $lamp = '#[\\Tests\\Support\\Attributes\\TestSubject(\\Domain\\Lamps\\Lamp::class)]';
        $chair = '#[\\Tests\\Support\\Attributes\\TestSubject(\\Domain\\Chairs\\Chair::class)]';

        $this->write($path, $this->classOf('OnlyLampTest', $lamp));
        $this->write('domain/Chairs/tests/FirstChairTest.php', $this->classOf('FirstChairTest', $chair));
        $this->write('domain/Chairs/tests/SecondChairTest.php', $this->classOf('SecondChairTest', $chair));

        require $this->root.'/'.$path;

        $guard = new TestSubjectGuard($this->root);

        $this->assertSame(0, $guard->verifySelected([\OnlyLampTest::class => $this->root.'/'.$path]));

        $this->expectExceptionMessageMatches('/(?=.*FirstChairTest\.php)(?=.*SecondChairTest\.php)/s');

        $guard->verify();
    }

    /**
     * The source of a feature test with the marks.
     */
    private function classOf(string $name, string ...$marks): string
    {
        $lines = implode("\n", $marks);

        return "<?php\n{$lines}\nfinal class {$name} extends \\Tests\\Support\\EngineTestCase {}\n";
    }

    /**
     * Places a source file in the fixture checkout.
     */
    private function write(string $relative, string $contents): void
    {
        $path = $this->root.'/'.$relative;

        $this->files->ensureDirectoryExists(dirname($path));

        $this->files->put($path, $contents);
    }
}
