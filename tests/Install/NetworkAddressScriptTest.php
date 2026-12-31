<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;

#[TestSubject('scripts/lib/network-address.sh')]
final class NetworkAddressScriptTest extends EngineTestCase
{
    use RunsOrbStack;

    private const string OPEN = 'compose up -d --no-deps --force-recreate network-door';

    private const string LOOK = 'compose ps --status running -q network-door';

    private const string CLOSE = 'compose --profile network-door stop network-door';

    private RecordedDocker $docker;

    private string $network;

    private string $kept;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = RecordedDocker::fromFile(base_path('tests/Recordings/Docker/network-address.json'));
        $this->network = $this->docker->home.'/updates/network';
        $this->kept = $this->docker->home.'/storage/network-address';

        $this->docker->addExecutable('openssl', "#!/bin/sh\nexec /usr/bin/openssl \"\$@\"\n");
        $this->docker->addExecutable('ps', <<<'SH'
            #!/bin/sh
            [ "$1" = -A ] || { tr '\0' ' ' < "/proc/$2/cmdline"; exit; }
            while read -r pid name ip; do
                echo "  $pid dns-sd -P Journal _https._tcp local 443 $name $ip"
            done < "$HOME/storage/network-address/announcer"
            cat "$HOME/others"
            SH);
        $this->answerForNames('');
        $this->docker->addExecutable('dns-sd', <<<'SH'
            #!/bin/sh
            trap 'exit 0' TERM
            while :; do sleep 0.05; done
            SH);

        File::ensureDirectoryExists($this->network);
        File::ensureDirectoryExists($this->docker->home.'/.update/requests');
        File::put($this->docker->home.'/others', '');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->switchTo('off');
        $this->round();
        $this->docker->stop();

        parent::tearDown();
    }

    public function test_a_new_journal_opens_before_anybody_looked_at_its_settings(): void
    {
        File::put($this->docker->home.'/.env', "APP_URL=http://localhost:54700\n");
        File::deleteDirectory($this->network);
        $this->round();

        $this->assertSame('on', trim(File::get($this->network.'/switch')));
        $this->assertSame('https://journal.local', $this->address());
    }

    public function test_a_journal_with_an_address_on_the_internet_stays_closed(): void
    {
        File::put($this->docker->home.'/.env', "APP_URL=https://journal.example.com\n");
        $this->round();

        $this->assertSame([], $this->docker->calls());
        $this->assertFileDoesNotExist($this->network.'/switch');
    }

    public function test_nothing_opens_once_an_owner_switched_it_off(): void
    {
        $this->switchTo('off');
        $this->round();

        $this->assertSame([], $this->docker->calls());
        $this->assertFileDoesNotExist($this->network.'/address');
        $this->assertFileDoesNotExist($this->kept.'/announcer');
    }

    public function test_the_pages_open_once_under_a_name_with_a_certificate_and_close_again(): void
    {
        $this->switchTo('on');
        $this->round();
        $this->round();

        $this->assertSame([self::OPEN, self::LOOK], $this->docker->calls());
        $this->assertSame('https://journal.local', $this->address());
        $this->assertSame('-P Journal _https._tcp local 443 journal.local 192.168.10.2', $this->announcement());
        $this->assertSame('DNS:journal.local', $this->certifiedName());

        $this->switchTo('off');
        $this->round();

        $this->assertSame(self::CLOSE, array_last($this->docker->calls()));
        $this->assertFileDoesNotExist($this->network.'/address');
        $this->assertFileDoesNotExist($this->kept.'/announcer');
    }

    public function test_a_name_another_machine_has_is_left_alone(): void
    {
        $this->answerForNames('case "$5" in journal.local) echo "ip_address: 192.168.10.9" ;; esac');
        $this->switchTo('on');
        $this->round();

        $this->assertSame('https://journal-2.local', $this->address());
        $this->assertSame('DNS:journal-2.local', $this->certifiedName());
    }

    public function test_another_address_of_the_machine_opens_the_pages_there_under_the_same_name(): void
    {
        $this->switchTo('on');
        $this->round();
        $certificate = File::get($this->kept.'/certificate.pem');
        $this->round('192.168.10.7');

        $this->assertSame([self::OPEN, self::OPEN], $this->docker->calls());
        $this->assertStringEndsWith(' journal.local 192.168.10.7', trim(File::get($this->kept.'/announcer')));
        $this->assertSame($certificate, File::get($this->kept.'/certificate.pem'));
    }

    public function test_a_changed_caddyfile_alone_makes_the_door_anew(): void
    {
        File::ensureDirectoryExists($this->docker->home.'/.docker/web');
        File::put($this->docker->home.'/.docker/web/NetworkCaddyfile', "old\n");
        $this->switchTo('on');
        $this->round();

        File::put($this->docker->home.'/.docker/web/NetworkCaddyfile', "new\n");
        $this->round();

        $this->assertSame([self::OPEN, self::OPEN], $this->docker->calls());
    }

    public function test_a_second_journal_on_the_machine_leaves_the_network_to_the_first(): void
    {
        $this->switchTo('on');
        $this->round();

        // The first goes on when it finds its own program among those that run, also at another address.
        $this->round('192.168.10.7');
        $this->assertSame('https://journal.local', $this->address());
        $this->switchTo('off');
        $this->round('192.168.10.7');

        $calls = $this->docker->calls();
        File::put(
            $this->docker->home.'/others',
            "  812 /usr/bin/dns-sd -P Journal _https._tcp local 443 journal.local 192.168.10.2\n",
        );
        $this->switchTo('on');
        $this->round();

        $this->assertSame('journal', $this->address());
        $this->assertSame($calls, $this->docker->calls());
        $this->assertFileDoesNotExist($this->kept.'/announcer');
    }

    public function test_open_pages_close_on_an_older_orbstack_and_open_after_the_update(): void
    {
        $this->switchTo('on');
        $this->round();
        $this->runOrbStack($this->docker, '2.2.5');
        $this->round();
        $this->round();

        $this->assertSame('docker', $this->address());
        $this->assertFileDoesNotExist($this->kept.'/announcer');

        $this->runOrbStack($this->docker, '2.3.0');
        $this->round();

        $doors = array_filter($this->docker->calls(), str_starts_with(?, 'compose'));
        $this->assertSame([self::OPEN, self::CLOSE, self::OPEN], array_values($doors));
        $this->assertSame('https://journal.local', $this->address());
    }

    public function test_ports_in_use_are_reported_in_place_of_an_address(): void
    {
        $this->docker->addExecutable('docker', "#!/bin/sh\nexit 1\n");
        $this->switchTo('on');
        $this->round(exitCode: 1);

        $this->assertSame('ports', $this->address());
        $this->assertFileDoesNotExist($this->kept.'/announcer');
    }

    public function test_ports_in_use_are_tried_again_after_ten_minutes_and_not_each_round(): void
    {
        $tries = $this->docker->home.'/tries';
        $this->docker->addExecutable('docker', "#!/bin/sh\ncase \"\$*\" in *' up '*) echo try >> {$tries} ;; esac\nexit 1\n");
        $this->switchTo('on');
        $this->round(exitCode: 1);
        $this->round();

        $this->assertCount(1, File::lines($tries)->filter());
        $this->assertSame('ports', $this->address());

        File::put($this->kept.'/refused', (string) (time() - 601));
        $this->round(exitCode: 1);

        $this->assertCount(2, File::lines($tries)->filter());
    }

    /**
     * Writes what the owner chose in Settings.
     */
    private function switchTo(string $word): void
    {
        File::put($this->docker->home.'/.update/requests/network-switch', $word.PHP_EOL);
    }

    /**
     * One round of the service on the host, on a machine with this address.
     */
    private function round(string $ip = '192.168.10.2', int $exitCode = 0): void
    {
        $script = base_path('tests/Fixtures/Install/network-address-round.sh');
        $round = $this->docker->run($script, ['RELEASE' => base_path(), 'NETWORK_IP' => $ip]);

        $this->assertSame($exitCode, $round->exitCode, $round->errorOutput);
    }

    /**
     * Puts a program on the machine that looks a name up, with these lines of shell as its answer.
     */
    private function answerForNames(string $lines): void
    {
        $this->docker->addExecutable('dscacheutil', "#!/bin/sh\n{$lines}\n");
    }

    private function address(): string
    {
        return trim(File::get($this->network.'/address'));
    }

    /**
     * What the program that answers for the name was started with.
     */
    private function announcement(): string
    {
        $process = Str::before(File::get($this->kept.'/announcer'), ' ');
        $command = str_replace("\0", ' ', File::get("/proc/{$process}/cmdline"));

        return trim(Str::after($command, 'dns-sd '));
    }

    private function certifiedName(): string
    {
        $certificate = openssl_x509_parse(File::get($this->kept.'/certificate.pem'));

        return $certificate['extensions']['subjectAltName'];
    }
}
