<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Connections;

use App\Deprecated\Http\Projects\TerminalBundle;
use PharData;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Entries\RouteEntryTestCase;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * A linked folder's stub downloads the served launcher bundle by its digest: the bytes match the digest and unpack to
 * the launcher; any other digest is not found.
 */
#[TestsRoute('GET', 'terminal.bundle-content')]
final class TerminalBundleControllerBundleContentGetTest extends RouteEntryTestCase
{
    private const string FOLDER_KEY = 'fedcba9876543210fedcba9876543210fedcba9876543210fedcba9876543210';

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->linkedFolder('/Users/lee/shop', 'lees-mac', self::FOLDER_KEY);
        $digest = $this->app->make(TerminalBundle::class)->version()->digest;

        return RouteCall::as(Caller::Public)
            ->headers(['Authorization' => 'Bearer '.self::FOLDER_KEY])
            ->parameters(['digest' => $digest]);
    }

    public function test_the_served_bundle_matches_its_digest_and_holds_the_launcher(): void
    {
        $call = $this->arrange($this->journal);
        $digest = $this->app->make(TerminalBundle::class)->version()->digest;

        $archive = (string) $this->send($call, Caller::Public)->assertOk()->getContent();

        $this->assertSame($digest, hash('sha256', $archive));
        $file = tempnam(sys_get_temp_dir(), 'bundle').'.tar';
        file_put_contents($file, $archive);
        $this->assertTrue(isset(new PharData($file)['launcher.sh']));
        unlink($file);
    }

    public function test_a_digest_the_journal_does_not_serve_is_not_found(): void
    {
        $this->arrange($this->journal);
        $other = RouteCall::as(Caller::Public)
            ->headers(['Authorization' => 'Bearer '.self::FOLDER_KEY])
            ->parameters(['digest' => str_repeat('0', 64)]);

        $this->send($other, Caller::Public)->assertNotFound();
    }
}
