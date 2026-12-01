<?php

declare(strict_types=1);

namespace Tests\Machinery\Seeding;

use App\Projects\Contracts\HostAddresses;
use Illuminate\Support\Facades\Http;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\Seeding\TestJournal;
use Tests\TestCase;

/**
 * A provider's git reads play its recording: its resolver answers the recorded addresses, a discovery the recorded
 * advertisement and a negotiation the recorded result; its identity read answers the recorded account.
 */
#[TestsMachinery(TestJournal::class)]
final class JournalProviderRecordingsTest extends TestCase
{
    use RefreshHookDatabase;

    private const string RECORDING = 'resources/recordings/providers/gitlab/git-read';

    public function test_a_played_provider_answers_its_recorded_addresses_and_git_reads(): void
    {
        $this->journal->playGitReadsOf('gitlab');

        $discovery = Http::get('https://gitlab.com/acme/shop.git/info/refs?service=git-upload-pack');
        $negotiation = Http::withBody('0000', 'application/x-git-upload-pack-request')
            ->post('https://gitlab.com/acme/shop.git/git-upload-pack');

        $this->assertSame(
            [
                ['172.65.251.78', '2606:4700:90:0:f22e:fbec:5bed:a9b9'],
                [],
                file_get_contents(base_path(self::RECORDING.'/discovery/answer.bin')),
                'application/x-git-upload-pack-advertisement',
                file_get_contents(base_path(self::RECORDING.'/upload-pack/answer.bin')),
            ],
            [
                $this->app->make(HostAddresses::class)->of('gitlab.com'),
                $this->app->make(HostAddresses::class)->of('example.com'),
                $discovery->body(),
                $discovery->header('Content-Type'),
                $negotiation->body(),
            ],
        );
    }

    public function test_a_played_identity_answers_its_recorded_addresses_and_account(): void
    {
        $this->journal->playIdentityOf('github');

        $account = Http::withToken('gho_recorded')->get('https://api.github.com/user');

        $this->assertSame(
            [['140.82.121.6'], 'octo-tester', 4200001],
            [
                $this->app->make(HostAddresses::class)->of('api.github.com'),
                $account->json('login'),
                $account->json('id'),
            ],
        );
    }
}
