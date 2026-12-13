<?php

declare(strict_types=1);

namespace Tests\Support\Parallel;

use Closure;
use Composer\InstalledVersions;
use Override;
use ParaTest\Options;
use ParaTest\RunnerInterface;
use ParaTest\WrapperRunner\SuiteLoader;
use ParaTest\WrapperRunner\WrapperRunner;
use ParaTest\WrapperRunner\WrapperWorker;
use PHPUnit\TestRunner\TestResult;
use PHPUnit\Util\ExcludeList;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * ParaTest's runner, except that a worker whose PHP process dies, such as on a fatal error in a fixture, fails the
 * tests it was running and is replaced, so the rest of the suite still runs; ParaTest's own loop stops the whole run.
 * It drives the same runner's state through steps bound to it, and names each crash once the run is done.
 */
final class CrashTolerantRunner implements RunnerInterface
{
    /**
     * Each crash's report: the tests the worker was running and what it printed.
     *
     * @var list<string>
     */
    private array $crashes = [];

    private readonly WrapperRunner $runner;

    public function __construct(Options $options, private readonly OutputInterface $output)
    {
        $this->runner = new WrapperRunner($options, $output);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function run(): int
    {
        $suite = $this->suiteRun();
        $exitCode = $suite($this->recordCrash(...), $this->workerForgetting());

        foreach ($this->crashes as $crash) {
            $this->output->writeln($crash);
        }

        if ($this->crashes === []) {
            return $exitCode;
        }

        $count = count($this->crashes);

        $this->output->writeln("{$count} worker(s) crashed: their tests failed and the rest of the run went on.");

        return max($exitCode, 2);
    }

    /**
     * Keeps a crashed worker's report for the end of the run.
     */
    private function recordCrash(WrapperWorker $worker): void
    {
        $this->crashes[] = $worker->getWorkerCrashedException()->getMessage();
    }

    /**
     * Forgets the files a crashed worker never wrote, so the run's end merges only the results that came; it is bound
     * to the runner.
     *
     * @return Closure(WrapperWorker): void
     */
    private function workerForgetting(): Closure
    {
        return Closure::bind(function (WrapperWorker $worker): void {
            unset($this->requiredTestResultFiles[$worker->testResultFile->getPathname()]);

            $lists = [
                'testResultFiles' => 'testResultFile',
                'junitFiles' => 'junitFile',
                'coverageFiles' => 'coverageFile',
                'teamcityFiles' => 'teamcityFile',
                'testdoxFiles' => 'testdoxFile',
                'resultCacheFiles' => 'resultCacheFile',
            ];

            foreach ($lists as $list => $property) {
                if (! isset($worker->{$property})) {
                    continue;
                }

                $crashedFile = $worker->{$property}->getPathname();

                $kept = [];

                foreach ($this->{$list} as $file) {
                    if ($file->getPathname() !== $crashedFile) {
                        $kept[] = $file;
                    }
                }

                $this->{$list} = $kept;

                @unlink($crashedFile);
            }
        }, $this->runner, WrapperRunner::class);
    }

    /**
     * WrapperRunner::run, whose loops replace a crashed worker instead of stopping; it is bound to the runner and is
     * handed the steps that keep and forget a crash.
     *
     * @return Closure(Closure(WrapperWorker): void, Closure(WrapperWorker): void): int
     */
    private function suiteRun(): Closure
    {
        return Closure::bind(function (Closure $crashed, Closure $forget): int {
            ExcludeList::addDirectory(InstalledVersions::getInstallPath('brianium/paratest').'/src');

            $suiteLoader = new SuiteLoader($this->options, $this->output, $this->codeCoverageFilterRegistry);
            $result = TestResult\Facade::result();

            $this->pending = $suiteLoader->tests;

            $this->printer->setTestCount($suiteLoader->testCount);

            $this->printer->start();

            $this->runTmpDir = $this->createRunTmpDir();

            $this->startWorkers();

            while ($this->pending !== [] && $this->workers !== []) {
                foreach ($this->workers as $token => $worker) {
                    if (! $worker->isRunning()) {
                        // A dead worker's results file never comes: its tests count as failed and a new worker takes over.
                        $crashed($worker);

                        $forget($worker);

                        unset($this->workers[$token]);

                        $worker = $this->startWorker($token);
                    }

                    if (! $worker->isFree()) {
                        continue;
                    }

                    $this->flushWorker($worker);

                    if ($this->options->maxBatchSize !== 0 && $this->batches[$token] >= $this->options->maxBatchSize) {
                        $this->destroyWorker($token);

                        $worker = $this->startWorker($token);
                    }

                    $pending = array_shift($this->pending);

                    if ($pending !== null) {
                        $worker->assign($pending);

                        $this->batches[$token] += count($pending);
                    }
                }

                usleep(1000);
            }

            $stopped = [];

            while ($this->workers !== []) {
                foreach ($this->workers as $token => $worker) {
                    if ($worker->isRunning()) {
                        if (! isset($stopped[$token]) && $worker->isFree()) {
                            $worker->stop();

                            $stopped[$token] = true;
                        }

                        continue;
                    }

                    if ($worker->isFree()) {
                        $this->flushWorker($worker);
                    } else {
                        $crashed($worker);

                        $forget($worker);
                    }

                    unset($this->workers[$token]);
                }

                usleep(1000);
            }

            return $this->complete($result);
        }, $this->runner, WrapperRunner::class);
    }
}
