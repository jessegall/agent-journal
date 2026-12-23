<?php

declare(strict_types=1);

namespace Tests\Support\LeftPrograms;

use PHPUnit\Event\TestSuite\Finished;
use PHPUnit\Event\TestSuite\FinishedSubscriber;
use PHPUnit\Runner\Extension\Extension;
use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Configuration;

/**
 * Ends the programs the tests of a class started and left running, such as after a test that was cut off, so they take
 * no processor time from the tests after it.
 */
final class LeftProgramsExtension implements Extension
{
    /**
     * Ends what is left after each class.
     */
    public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void
    {
        $facade->registerSubscriber(new class implements FinishedSubscriber
        {
            public function notify(Finished $event): void
            {
                if ($event->testSuite()->isForTestClass()) {
                    LeftPrograms::end();
                }
            }
        });
    }
}
