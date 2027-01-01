<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Http\Middleware\ActAsDriverRun;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The script that closes what agents' containers may reach, and the front door's port they are sent to.
 */
#[TestSubject('installer/helm/journal/files/lib/agents-network.sh')]
final class AgentsNetworkScriptTest extends EngineTestCase
{
    /**
     * The address that hands out a sign-in, which only the user's own machine asks for: no agent in a container may.
     */
    private const string MACHINE_SIGN_IN = '/terminal/sessions/login';

    /**
     * What only a launcher on a user's own machine asks for: for a child agent there, and to bring work to another machine.
     */
    private const array MACHINE_ADDRESSES = [
        self::MACHINE_SIGN_IN,
        '/terminal/sessions/busy-turn',
        '/terminal/sessions/context-window',
        '/terminal/sessions/copy',
        '/terminal/sessions/flags',
        '/projects/bundles/work',
        '/projects/bundles/{project}/{bundle}/parts/{part}',
        '/projects/bundles/{project}/{bundle}/finish',
        '/projects/bundles/{project}/{bundle}/published',
        '/machines/snapshots',
    ];

    /**
     * What a container asks for through another program of the journal: the changes of a file go to /file-edits.
     */
    private const string FILE_CHANGES = '/file-changes';

    private const string SCRIPT = 'installer/helm/journal/files/lib/agents-network.sh';

    public function test_the_journal_and_the_agents_own_networks_stay_open_and_every_other_private_address_closes(): void
    {
        $this->assertSame([
            '-m conntrack --ctstate ESTABLISHED,RELATED -j ACCEPT',
            '-d 172.30.209.10 -p tcp --dport 54701 -j ACCEPT',
            '-d 172.30.209.10 -p tcp --dport 6379 -j ACCEPT',
            '-d 10.0.2.3 -p udp --dport 53 -j ACCEPT',
            '-d 10.0.2.3 -p tcp --dport 53 -j ACCEPT',
            '-d 10.210.0.0/16 -j RETURN',
            '-d 0.0.0.0/8 -j DROP',
            '-d 10.0.0.0/8 -j DROP',
            '-d 100.64.0.0/10 -j DROP',
            '-d 127.0.0.0/8 -j DROP',
            '-d 169.254.0.0/16 -j DROP',
            '-d 172.16.0.0/12 -j DROP',
            '-d 192.168.0.0/16 -j DROP',
        ], $this->rulesOf('172.30.209.10 54701 10.0.2.3 10.210.0.0/16 ""'));
    }

    public function test_a_cluster_closes_its_own_ranges_too_and_leaves_one_port_to_the_internet(): void
    {
        $rules = $this->rulesOf('10.43.0.9 54700 10.43.0.10 10.210.0.0/16 "203.0.113.0/24 198.51.100.0/24" 443');

        $this->assertSame([
            '-d 203.0.113.0/24 -j DROP',
            '-d 198.51.100.0/24 -j DROP',
            '-j JOURNAL-OPEN',
            '-p tcp --dport 443 -j ACCEPT',
            '-j DROP',
        ], array_slice($rules, -5));
    }

    public function test_what_one_container_may_reach_comes_after_every_closed_range(): void
    {
        $rules = $this->rulesOf('10.43.0.9 54700 10.43.0.10 10.210.0.0/16 "203.0.113.0/24" 443');

        $this->assertSame(['-d 203.0.113.0/24 -j DROP', '-j JOURNAL-OPEN'], array_slice($rules, -4, 2));
    }

    public function test_an_address_opens_for_the_address_and_the_network_card_of_one_container(): void
    {
        $docker = 'docker() { case "$*" in *Annotations*) echo "203.0.113.7:22 db.example.com:5432";; '
            .'*) echo "172.29.0.2 02:42:ac:1d:00:02";; esac; }';

        $this->assertSame([
            '-A JOURNAL-OPEN -s 172.29.0.2 -m mac --mac-source 02:42:ac:1d:00:02 -d 203.0.113.7 -p tcp --dport 22'
                .' -m comment --comment c1 -j ACCEPT',
            '-A JOURNAL-OPEN -s 172.29.0.2 -m mac --mac-source 02:42:ac:1d:00:02 -d db.example.com -p tcp --dport 5432'
                .' -m comment --comment c1 -j ACCEPT',
        ], $this->linesOf("{$docker}; open_addresses_of c1"));
    }

    public function test_a_container_without_addresses_opens_nothing(): void
    {
        $this->assertSame([], $this->linesOf('docker() { echo ""; }; open_addresses_of c1'));
    }

    public function test_the_pods_own_containers_keep_one_port_outside_and_the_addresses_of_the_cluster(): void
    {
        $lines = $this->linesOf('restrict_pod 443 10.43.0.9 10.43.0.10 "203.0.113.0/24"');

        $this->assertContains('-A JOURNAL-POD -d 203.0.113.0/24 -j RETURN', $lines);

        $this->assertSame([
            '-A JOURNAL-POD -p tcp --dport 443 -j RETURN',
            '-A JOURNAL-POD -j DROP',
            '-C OUTPUT -j JOURNAL-POD',
        ], array_slice($lines, -3));
    }

    public function test_one_rule_makes_every_connection_fit_the_smallest_network_on_its_way(): void
    {
        $rule = 'FORWARD -p tcp --tcp-flags SYN,RST SYN -j TCPMSS --clamp-mss-to-pmtu';
        $first = $this->linesOf('iptables() { echo "$*"; [ "$3" != -C ]; }; fit_packets');

        $this->assertSame(["-t mangle -C {$rule}", "-t mangle -A {$rule}"], $first);
        $this->assertSame(["-t mangle -C {$rule}"], $this->linesOf('fit_packets'));
    }

    public function test_the_port_agents_are_sent_to_answers_every_address_a_run_calls(): void
    {
        $rule = '/:54701 \{\s+import no_worker\s+import no_demo_names\s+@other not path (.+)/';

        preg_match($rule, File::get(base_path('.docker/web/Caddyfile')), $match);

        $offered = explode(' ', trim($match[1]));

        $called = collect(Facades\Route::getRoutes()->getRoutes())
            ->filter(self::isCalledByRun(...))
            ->map(static fn (Route $route): string => "/{$route->uri()}")
            ->reject(self::FILE_CHANGES)
            ->reject(static fn (string $address): bool => in_array($address, self::MACHINE_ADDRESSES, true));

        $this->assertNotEmpty($called);

        $actual = $called->reject(static fn (string $address): bool => array_any(
            $offered,
            static fn (string $pattern): bool => fnmatch($pattern, $address),
        ))->values()->all();

        $this->assertSame([], $actual);

        $this->assertFalse(array_any($offered, fnmatch(?, '/login')));
        $this->assertFalse(array_any($offered, fnmatch(?, self::MACHINE_SIGN_IN)));
    }

    /**
     * Whether a run calls the route, while it is open or also after it ended.
     */
    private static function isCalledByRun(Route $route): bool
    {
        return array_intersect([ActAsDriverRun::class, ActAsDriverRun::ALSO_ENDED], $route->gatherMiddleware()) !== [];
    }

    /**
     * The rules the script adds to its own chain, in their order.
     *
     * @param  string  $arguments
     * @return list<string>
     */
    private function rulesOf(string $arguments): array
    {
        preg_match_all(
            '/^-A JOURNAL-[0-9a-f]{8} (.+)$/m',
            implode("\n", $this->linesOf("restrict_agents {$arguments}")),
            $rules,
        );

        return $rules[1];
    }

    /**
     * What the script gives iptables when it runs the command, a line for each call.
     *
     * @param  string  $command
     * @return list<string>
     */
    private function linesOf(string $command): array
    {
        $script = base_path(self::SCRIPT);
        $run = Process::run(['sh', '-c', "iptables() { echo \"\$*\"; }; . {$script}; {$command}"])->throw();

        return array_values(array_filter(explode("\n", $run->output())));
    }
}
