<?php

declare(strict_types=1);

namespace Tests\Everything\Calls;

use App\Engine\Bus\Command;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use Tests\Everything\Inputs\CallInput;
use Tests\Everything\Inputs\CommandInputs;
use Tests\Everything\Inputs\RecordFinder;
use Tests\Everything\Inputs\RuleInputs;
use Tests\Everything\Inputs\RuleValueMaker;

/**
 * Runs a command a page may run with each input its own rules give.
 */
trait RunsEveryAction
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
        $name = class_basename($command);
        $this->prepareWalkedAction($name);

        $make = function (RecordFinder $finder, array $heard) use ($command, $name): array {
            $commands = new CommandInputs(new RuleInputs(new RuleValueMaker($finder)), $finder);
            $target = $commands->targetOf($command)->map(static fn (string $id): string => "/{$id}")->getOrElse('');
            $address = "/actions/{$name}{$target}";

            return [
                $commands->of($command, $heard),
                function (CallInput $input) use ($address, $name): TestResponse {
                    $this->keepFiles();
                    $this->prepareWalkedActionCall($name);

                    $response = $this->post($address, $input->values, ['Referer' => url('/tasks')]);

                    return $this->answerPasswordQuestion($response);
                },
            ];
        };

        $this->assertEachRunsOrIsRefused('command', $name, $make, self::refusalIn(...));
    }
}
