<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Http\Middleware\ActAsDriverRun;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;

/**
 * The script that closes what agents' containers may reach, and the front door's port they are sent to.
 */
#[ScriptTest('installer/helm/journal/files/lib/agents-network.sh')]
final class AgentsNetworkScriptTest extends EngineTestCase
{
    /**
     * The script.
     */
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
            '-p tcp --dport 443 -j ACCEPT',
            '-j DROP',
        ], array_slice($rules, -4));
    }

    public function test_an_address_the_installation_opens_comes_before_what_is_closed(): void
    {
        $rules = $this->rulesOf('10.43.0.9 54700 10.43.0.10 10.210.0.0/16 "" 443 "203.0.113.7/32:22 10.1.0.0/16:5432 "');

        $this->assertSame([
            '-d 10.210.0.0/16 -j RETURN',
            '-d 203.0.113.7/32 -p tcp --dport 22 -j ACCEPT',
            '-d 10.1.0.0/16 -p tcp --dport 5432 -j ACCEPT',
            '-d 0.0.0.0/8 -j DROP',
        ], array_slice($rules, 5, 4));
    }

    public function test_the_port_agents_are_sent_to_answers_every_address_a_run_calls(): void
    {
        preg_match('/:54701 \{\s+@other not path (.+)/', File::get(base_path('.docker/web/Caddyfile')), $match);

        $offered = explode(' ', trim($match[1]));

        $called = collect(Facades\Route::getRoutes()->getRoutes())
            ->filter(static fn (Route $route): bool => in_array(ActAsDriverRun::class, $route->gatherMiddleware(), true))
            ->map(static fn (Route $route): string => "/{$route->uri()}");

        $this->assertNotEmpty($called);

        $actual = $called->reject(static fn (string $address): bool => array_any(
            $offered,
            static fn (string $pattern): bool => fnmatch($pattern, $address),
        ))->values()->all();

        $this->assertSame([], $actual);

        $this->assertFalse(array_any($offered, fnmatch(?, '/login')));
    }

    /**
     * The rules the script adds to its own chain, in their order.
     *
     * @param  string  $arguments
     * @return list<string>
     */
    private function rulesOf(string $arguments): array
    {
        $script = base_path(self::SCRIPT);
        $run = Process::run(['sh', '-c', "iptables() { echo \"\$*\"; }; . {$script}; restrict_agents {$arguments}"])->throw();

        preg_match_all('/^-A JOURNAL-[0-9a-f]{8} (.+)$/m', $run->output(), $rules);

        return $rules[1];
    }
}
