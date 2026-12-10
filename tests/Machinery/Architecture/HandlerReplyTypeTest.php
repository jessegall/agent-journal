<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use App\Bus\Results\AfterCommit;
use App\States\Decisions\StateReplyDecision;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\HandlerReplyTypeScan;
use Tests\Fixtures\HandlerAnswerType\AfterCommitResultHandler;
use Tests\Fixtures\HandlerAnswerType\CardDrawn;
use Tests\Fixtures\HandlerAnswerType\DecisionResultHandler;
use Tests\Fixtures\HandlerAnswerType\EventResultHandler;
use Tests\Fixtures\HandlerAnswerType\WrongTypeHandler;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A command handler's result matches its command's declared result: a returned, a yielded and a terminal command, a
 * HandlerAnswer of the declared value and a yielded AfterCommit whose reply is null all pass; a value of another type,
 * and an AfterCommit, a decision or an event standing as the business result, are found.
 */
#[TimeLimit(seconds: 30, reason: 'It parses every PHP file of the app and the domains.')]
final class HandlerReplyTypeTest extends TestCase
{
    public function test_the_parity_shapes_pass_and_each_wrong_result_is_found(): void
    {
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(HandlerReplyTypeScan::class, [dirname(__DIR__).'/Fixtures/HandlerAnswerType']) as $findings) {
            foreach ($findings as $finding) {
                $found[] = [$finding['line'], $finding['message']];
            }
        }

        sort($found);

        $this->assertSame(
            [
                [13, self::protocol(EventResultHandler::class, CardDrawn::class)],
                [13, sprintf(HandlerReplyTypeScan::MESSAGE, WrongTypeHandler::class.'::handle', 'int', 'string')],
                [14, self::protocol(DecisionResultHandler::class, StateReplyDecision::class)],
                [18, self::protocol(AfterCommitResultHandler::class, AfterCommit::class)],
            ],
            $found,
        );
    }

    public function test_every_handlers_result_matches_its_commands_declared_result(): void
    {
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(HandlerReplyTypeScan::class, [app_path(), ...DomainFileReader::domainCode()]) as $path => $findings) {
            foreach ($findings as $finding) {
                $found[] = substr($path, strlen(base_path()) + 1).":{$finding['line']} {$finding['message']}";
            }
        }

        $this->assertNoResults($found, implode("\n", $found));
    }

    private static function protocol(string $handler, string $piece): string
    {
        return sprintf(HandlerReplyTypeScan::PROTOCOL_MESSAGE, "{$handler}::handle", $piece);
    }
}
