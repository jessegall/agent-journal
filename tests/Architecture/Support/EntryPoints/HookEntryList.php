<?php

declare(strict_types=1);

namespace Tests\Architecture\Support\EntryPoints;

use App\Deprecated\Drivers\Claude\ClaudeAdapter;
use App\Deprecated\Drivers\Codex\CodexAdapter;
use App\Deprecated\Drivers\Contracts\DriverAdapterRegistry as DriverAdapterRegistryContract;
use App\Deprecated\Drivers\Hooks\Enums\HookEvent;
use App\Deprecated\Http\Controllers\Hooks\NarrationController;
use App\Engine\Reflection\Reflector;
use Tests\Deprecated\Support\Entries\JournalHook;
use Tests\Deprecated\Support\ScanCache\ScanCache;

/**
 * Every moment a driver's hooks reach the journal: each native event of each hook protocol that a HookEvent case
 * reads, tested in core's hooks folder.
 */
final readonly class HookEntryList
{
    public function __construct(private DriverAdapterRegistryContract $adapters) {}

    /**
     * @return list<EntryPoint>
     */
    public function entries(): array
    {
        $known = array_filter($this->nativeEvents(), fn (array $event) => HookEvent::tryFrom($event[1]) !== null);
        $known[] = [NarrationController::PROTOCOL, JournalHook::AgentNarrated->value];

        return array_values(array_map(
            fn (array $event) => new EntryPoint(
                EntryType::Hook,
                "{$event[0]} {$event[1]}",
                'tests/'.EntryType::Hook->folder(),
            ),
            $known,
        ));
    }

    /**
     * Each native event no HookEvent case reads, as its protocol and event.
     *
     * @return list<string>
     */
    public function unknownEvents(): array
    {
        $settings = [
            ClaudeAdapter::PROTOCOL => 'app/Drivers/Claude/resources/managed-settings.json',
            CodexAdapter::PROTOCOL => 'app/Drivers/Codex/resources/hooks.json',
        ];
        $unknown = [];

        foreach ($settings as $protocol => $path) {
            $configuration = json_decode((string) file_get_contents(base_path($path)), true, flags: JSON_THROW_ON_ERROR);

            foreach (array_keys($configuration['hooks']) as $event) {
                if (HookEvent::tryFrom($event) === null) {
                    $unknown[] = "{$protocol} {$event}";
                }
            }
        }

        return $unknown;
    }

    /**
     * @return list<array{string, string}> each protocol with one of its native events
     */
    private function nativeEvents(): array
    {
        $events = [];

        foreach ($this->adapters->all() as $adapter) {
            $path = Reflector::of($adapter)->fileName()->get();

            foreach (ScanCache::findings(new HookCasesScan(), [$path]) as $event) {
                $events[] = [
                    $adapter->hookProtocol(),
                    $event,
                ];
            }
        }

        return $events;
    }
}
