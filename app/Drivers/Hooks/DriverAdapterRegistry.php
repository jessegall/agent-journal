<?php

declare(strict_types=1);

namespace App\Drivers\Hooks;

use App\Drivers\Claude\ClaudeAdapter;
use App\Drivers\Codex\CodexAdapter;
use App\Drivers\Contracts\DriverAdapter;
use App\Drivers\Contracts\DriverAdapterRegistry as DriverAdapterRegistryContract;
use App\Drivers\Exceptions\HookProtocolUnknown;

/**
 * The adapter of each native hook protocol the journal reads, keyed by the protocol it names.
 *
 * @deprecated
 */
final readonly class DriverAdapterRegistry implements DriverAdapterRegistryContract
{
    /**
     * @var array<string, DriverAdapter>
     */
    private array $adapters;

    public function __construct(ClaudeAdapter $claudeCode, CodexAdapter $codex)
    {
        $this->adapters = [
            $claudeCode::hookProtocol() => $claudeCode,
            $codex::hookProtocol() => $codex,
        ];
    }

    public function for(string $protocol): DriverAdapter
    {
        return $this->adapters[$protocol] ?? throw HookProtocolUnknown::for($protocol);
    }

    public function all(): array
    {
        return array_values($this->adapters);
    }

    public function supports(string $protocol): bool
    {
        return array_key_exists($protocol, $this->adapters);
    }
}
