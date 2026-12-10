<?php

declare(strict_types=1);

namespace Tests\Unit\Tools;

use Illuminate\Container\Container;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\TestCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Tools\RenameNames;

/**
 * The one rename tool: one dry run over the fixture of names lists every PHP and frontend name the pairs of its map
 * change, and writes nothing.
 */
#[TimeLimit(seconds: 60, reason: 'It reads the names of the fixture, whose words the whole scan learned.')]
final class RenameToolTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/Architecture/Names';

    public function test_one_rename_run_lists_every_pair_of_its_map_for_php_and_frontend_names(): void
    {
        $renames = $this->renamePairsIn($this->listingOfRun('--map=ledger:account,runner:worker'));

        $this->assertContains(['LedgerRunner', 'AccountWorker'], $renames);
        $this->assertContains(['ledgerToCheck', 'accountToCheck'], $renames);
    }

    private function listingOfRun(string $map): string
    {
        $files = DomainFileReader::in([base_path(self::FIXTURE)]);
        $tool = RenameNames::fromArguments([$map, '--path='.self::FIXTURE]);

        ob_start();

        try {
            $tool->run(new CodebaseTree($files), new Committer(false), new Container());
        } finally {
            $listing = (string) ob_get_clean();
        }

        return $listing;
    }

    /**
     * Each line of a rename listing that names an old and a new name, as the pair of them.
     *
     * @return list<list<string>>
     */
    private function renamePairsIn(string $listing): array
    {
        $lines = array_filter(array_map(trim(...), explode("\n", $listing)));

        return array_values(array_map($this->renamePairOf(...), $lines));
    }

    /**
     * The old name, without its namespace, and the new name a listing line ends with.
     *
     * @return list<string>
     */
    private function renamePairOf(string $line): array
    {
        $words = explode(' ', $line);
        $oldName = array_slice(explode('\\', $words[count($words) - 2]), -1)[0];

        return [$oldName, end($words)];
    }
}
