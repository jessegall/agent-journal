<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\UnusedChildReplyScan;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A command handler yields a child command only when it uses the child's reply or its class declares AtomicChildren:
 * a child whose answer nothing needs runs after the commit instead, as an AfterCommit fact's listener would run it.
 */
#[TimeLimit(seconds: 15, reason: 'It parses the project files it judges.')]
final class UnusedChildReplyTest extends TestCase
{
    private const string HOW_TO_FIX = 'Each of these handlers yields a child and never uses its reply: run it after the'
        .' commit, or mark the handler AtomicChildren when it must commit with the handler:';

    private const string FIXTURES = 'tests/Fixtures/PhpStan/HandlerAnswerType';

    public function test_no_handler_yields_a_child_whose_reply_it_never_uses(): void
    {
        $this->assertNoFindings($this->unusedRepliesIn(['app', 'domain']), self::HOW_TO_FIX);
    }

    public function test_only_an_unused_reply_of_an_unmarked_handler_is_found(): void
    {
        $this->assertSame(
            [self::FIXTURES.'/UnusedDrawHandler.php:14 Tests\Fixtures\PhpStan\HandlerAnswerType\UnusedDrawHandler yields Tests\Fixtures\PhpStan\HandlerAnswerType\DrawCardCommand'],
            $this->unusedRepliesIn([self::FIXTURES]),
        );
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function unusedRepliesIn(array $folders): array
    {
        $found = [];

        foreach (ScanCache::findingsInFolders(new UnusedChildReplyScan(), array_map(base_path(...), $folders)) as $path => $yields) {
            $file = substr($path, strlen(base_path()) + 1);

            foreach ($yields as $yield) {
                $found[] = "{$file}:{$yield['line']} {$yield['handler']} yields {$yield['command']}";
            }
        }

        sort($found);

        return $found;
    }
}
