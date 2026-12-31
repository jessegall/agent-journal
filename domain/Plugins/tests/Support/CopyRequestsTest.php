<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Plugins\Dto\PendingCopy;
use Domain\Plugins\Support\CopyRequests;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CopyRequests::class)]
final class CopyRequestsTest extends EngineTestCase
{
    /**
     * @return iterable<string, array{Option<string>}>
     */
    public static function baseFolders(): iterable
    {
        yield 'over the newest scan' => [new Some('scans/first')];

        yield 'without a scan' => [new None()];
    }

    /**
     * @param  Option<string>  $baseFolder
     */
    #[DataProvider('baseFolders')]
    public function test_a_waiting_call_comes_back_whole_from_a_cache_that_gives_no_objects(Option $baseFolder): void
    {
        $requests = new CopyRequests(new Repository(new ArrayStore(true, [])));
        $call = new PendingCopy('plugin', 'project-plugin', 'check', ['paths' => ['app']], 'actor', $baseFolder);

        $requests->keep('process', $call);

        $this->assertEquals($call, $requests->find('process')->get());
        $this->assertEquals($call, $requests->take('process')->get());
        $this->assertTrue($requests->take('process')->isEmpty());
    }
}
