<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Http\Contracts\DnsHostResolver;
use Illuminate\Support\Facades\Http;
use Tests\Support\NamedHostResolver;

/**
 * Has the list of included plugins at an address of the test, naming the line counter at the commit its Git container
 * prints.
 */
trait ListsIncludedPlugins
{
    private const string INCLUDED_LIST = 'https://plugins.example/included.json';

    private const array LINE_COUNTER_ENTRY = [
        'key' => 'line-counter',
        'version' => '1.0.0',
        'repository' => 'https://git.example/plugins/line-counter.git',
        'revision' => 'v1.0.0',
        'commit' => '0123456789abcdef0123456789abcdef01234567',
    ];

    /**
     * The entries the list holds now.
     *
     * @var list<array<string, string>>
     */
    private array $includedEntries;

    /**
     * Lets the list of included plugins hold the entries.
     *
     * @param  list<array<string, string>>  $entries
     */
    private function includes(array $entries = [self::LINE_COUNTER_ENTRY]): void
    {
        $isListed = isset($this->includedEntries);

        $this->includedEntries = $entries;

        if ($isListed) {
            return;
        }

        $this->findIncludedHost();

        Http::fake([self::INCLUDED_LIST => fn () => Http::response([
            'format' => 1,
            'plugins' => $this->includedEntries,
        ])]);
    }

    /**
     * Has the list of included plugins at an address nothing answers at.
     */
    private function cannotReachIncluded(): void
    {
        $this->findIncludedHost();

        Http::fake([self::INCLUDED_LIST => Http::response('', 503)]);
    }

    /**
     * Points the journal at the list of the test, whose host answers at a public address.
     */
    private function findIncludedHost(): void
    {
        config(['plugins.included_list' => self::INCLUDED_LIST]);

        $this->app->instance(DnsHostResolver::class, new NamedHostResolver([
            'plugins.example' => ['93.184.215.14'],
            'git.example' => ['93.184.215.14'],
        ]));
    }
}
