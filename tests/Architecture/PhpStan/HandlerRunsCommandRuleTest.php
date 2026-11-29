<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan;

use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\JournalCommands;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Tests\Fixtures\PhpStan\HandlerRunsCommand\AliasedBusHandler;
use Tests\Fixtures\PhpStan\HandlerRunsCommand\ContractWorkHandler;
use Tests\Fixtures\PhpStan\HandlerRunsCommand\FacadeFactHandler;
use Tests\Fixtures\PhpStan\HandlerRunsCommand\FixtureMessageWork;
use Tests\Fixtures\PhpStan\HandlerRunsCommand\ManualChild;
use Tests\Fixtures\PhpStan\HandlerRunsCommand\NullsafeBusHandler;
use Tests\Fixtures\PhpStan\HandlerRunsCommand\PrivateHelperHandler;

/**
 * A handler that runs a child or publishes a fact by hand is reported where the call is written, however it reaches
 * it; a yielded child, a yielded AfterCommit, a read budget's run and a caller outside every handler pass.
 *
 * @extends RuleTestCase<HandlerRunsCommandRule>
 */
final class HandlerRunsCommandRuleTest extends RuleTestCase
{
    private const string FIXTURES = 'Tests\\Fixtures\\PhpStan\\HandlerRunsCommand\\';

    public function test_a_handler_must_yield_its_child(): void
    {
        $run = CommandBus::class.'::run()';

        $this->analyse(glob(dirname(__DIR__, 2).'/Fixtures/PhpStan/HandlerRunsCommand/*.php') ?: [], [
            $this->reach(AliasedBusHandler::class.'::handle', $run, [], 19),
            $this->reach(ContractWorkHandler::class.'::handle', $run, [FixtureMessageWork::class.'::assign'], 19),
            $this->reach(FacadeFactHandler::class.'::handle', '->publishAfterCommit()', [], 17),
            $this->reach(ManualChild::class.'::handle', $run, [], 15),
            $this->reach(NullsafeBusHandler::class.'::handle', $run, [], 17),
            $this->reach(
                PrivateHelperHandler::class.'::handle',
                JournalCommands::class.'::runAsJournal()',
                [PrivateHelperHandler::class.'::runChild'],
                23,
            ),
        ]);
    }

    protected function getRule(): Rule
    {
        return new HandlerRunsCommandRule([self::FIXTURES]);
    }

    protected function getCollectors(): array
    {
        return [new HandlerCallCollector(), new HandlerClassCollector()];
    }

    /**
     * @param  list<string>  $through
     * @return array{string, int}
     */
    private function reach(string $root, string $call, array $through, int $line): array
    {
        return [sprintf(HandlerRunsCommandRule::MESSAGE, $root, $call, implode(' -> ', [$root, ...$through])), $line];
    }
}
