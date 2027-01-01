<?php

declare(strict_types=1);

namespace Tests\Support\Subjects;

use Override;
use PHPUnit\Event\Code\TestMethod;
use PHPUnit\Event\TestRunner\ExecutionStarted;
use PHPUnit\Event\TestRunner\ExecutionStartedSubscriber;
use PHPUnit\Event\TestSuite\Filtered;
use PHPUnit\Event\TestSuite\FilteredSubscriber;
use PHPUnit\Event\TestSuite\Loaded;
use PHPUnit\Event\TestSuite\LoadedSubscriber;
use PHPUnit\Event\TestSuite\TestSuite;
use PHPUnit\Runner\Extension\Extension;
use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Configuration;
use RuntimeException;

/**
 * Checks the subjects of the final suite before any of its tests runs.
 */
final class TestSubjectExtension implements ExecutionStartedSubscriber, Extension
{
    private TestSubjectGuard $guard;

    private bool $isExtension;

    private bool $whole;

    private TestSuite $selection;

    #[Override]
    public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void
    {
        $extension = getenv('JOURNAL_EXTENSION_PATH');
        $project = dirname(__DIR__, 3);
        $isExtension = is_string($extension) && $extension !== '';
        $root = $isExtension ? $extension : $project;
        $this->isExtension = $isExtension;
        $this->whole = ! $this->isExtension
            && getenv('TEST_TOKEN') === false
            && ! $configuration->hasCliArguments()
            && ! $configuration->hasTestFilesFile()
            && $configuration->includeTestSuites() === []
            && $configuration->hasConfigurationFile()
            && $configuration->configurationFile() === $project.'/phpunit.xml';

        $this->guard = new TestSubjectGuard($root);

        $facade->registerSubscribers(
            $this,
            new class($this) implements LoadedSubscriber
            {
                public function __construct(private readonly TestSubjectExtension $extension) {}

                #[Override]
                public function notify(Loaded $event): void
                {
                    $this->extension->select($event->testSuite());
                }
            },
            new class($this) implements FilteredSubscriber
            {
                public function __construct(private readonly TestSubjectExtension $extension) {}

                #[Override]
                public function notify(Filtered $event): void
                {
                    $this->extension->select($event->testSuite());
                }
            },
        );
    }

    /**
     * Keeps the latest selection until PHPUnit has applied every filter.
     */
    public function select(TestSuite $suite): void
    {
        $this->selection = $suite;
    }

    #[Override]
    public function notify(ExecutionStarted $event): void
    {
        $suite = $this->selection ?? $event->testSuite();
        unset($this->selection);

        try {
            if ($this->whole) {
                $this->guard->verify();
            } else {
                $this->verifySelection($suite);
            }
        } catch (RuntimeException $refused) {
            fwrite(STDERR, $refused->getMessage().PHP_EOL);

            exit(1);
        }
    }

    /**
     * Checks the test declarations in the selected suite and its subject folders.
     */
    private function verifySelection(TestSuite $suite): void
    {
        $selected = [];

        foreach ($suite->tests() as $test) {
            if ($test instanceof TestMethod) {
                $selected[$test->className()] = $test->file();
            }
        }

        $this->guard->verifySelected($selected, $this->isExtension);
    }
}
