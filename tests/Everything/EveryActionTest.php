<?php

declare(strict_types=1);

namespace Tests\Everything;

use App\Engine\Bus\Command;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use Tests\Everything\Calls\CallsWithEachInput;
use Tests\Everything\Calls\CommandList;
use Tests\Everything\Inputs\CallInput;
use Tests\Everything\Inputs\CommandInputs;
use Tests\Everything\Inputs\RecordFinder;
use Tests\Everything\Inputs\RuleInputs;
use Tests\Everything\Inputs\RuleValueMaker;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Runs every command a page may run, with each input its own rules give, in a journal full of records.
 */
#[WalkerTest]
#[TimeLimit(60, 'it runs a command with each of its inputs in a journal full of records')]
final class EveryActionTest extends FullDatabaseTestCase
{
    use CallsWithEachInput;

    /**
     * @param  class-string<Command>  $command
     */
    #[DataProviderExternal(CommandList::class, 'all')]
    public function test_it_runs_or_refuses_in_words_with_every_input(string $command): void
    {
        $this->withExceptionHandling();
        $this->withoutMiddleware(ThrottleRequests::class);

        $make = function (RecordFinder $finder, array $heard) use ($command): array {
            $commands = new CommandInputs(new RuleInputs(new RuleValueMaker($finder)), $finder);
            $target = $commands->targetOf($command)->map(static fn (string $id): string => "/{$id}")->getOrElse('');
            $address = '/actions/'.class_basename($command).$target;

            return [
                $commands->of($command, $heard),
                function (CallInput $input) use ($address): TestResponse {
                    $this->keepFiles();

                    return $this->post($address, $input->values, ['Referer' => url('/tasks')]);
                },
            ];
        };

        $this->assertEachRunsOrIsRefused('command', class_basename($command), $make, self::refusalIn(...));
    }
}
