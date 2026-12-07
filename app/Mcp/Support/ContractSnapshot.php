<?php

declare(strict_types=1);

namespace App\Mcp\Support;

use App\Mcp\Enums\DiscoveryProfile;
use App\Mcp\Servers\JournalServer;
use App\States\Engine\Enums\RefusalCode;
use Laravel\Mcp\Enums\ProtocolVersion;

final readonly class ContractSnapshot
{
    public const string PATH = 'resources/mcp/contract-v1.json';

    private const int JSON_FLAGS = JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

    public function __construct(private McpCatalogue $catalogue) {}

    public function render(): string
    {
        $profiles = $this->toolProfiles();

        $versions = $this->protocolVersions();

        sort($versions);
        $refusals = array_column(RefusalCode::cases(), 'value');
        sort($refusals);

        $sorted = self::sorted([
            'contract_version' => JournalServer::contractVersion(),
            'protocol_versions' => $versions,
            'profiles' => $profiles,
            'resources' => $this->catalogue->resourceDefinitions(),
            'refusal_codes' => $refusals,
        ]);

        return json_encode($sorted, self::JSON_FLAGS | JSON_PRETTY_PRINT)."\n";
    }

    private static function sorted(mixed $node): mixed
    {
        if (! self::isNodeArray($node)) {
            return $node;
        }

        if (! self::isList($node)) {
            ksort($node, SORT_STRING);
        }

        return array_map(self::sorted(...), $node);
    }

    /** @return array<int, string> */
    private function protocolVersions(): array
    {
        $supported = ProtocolVersion::serverSupported();
        $initialize = ProtocolVersion::initializeSupported();

        return array_unique([...$supported, ...$initialize]);
    }

    /** @return array<string, array<string, array<string, mixed>>> */
    private function toolProfiles(): array
    {
        $profiles = [];

        foreach (DiscoveryProfile::cases() as $profile) {
            $profiles[$profile->value] = $this->catalogue->toolDefinitionsFor($profile->toolClasses());
        }

        return $profiles;
    }

    /** @phpstan-assert-if-true array<array-key, mixed> $node */
    private static function isNodeArray(mixed $node): bool
    {
        return is_array($node);
    }

    /** @param  array<array-key, mixed>  $node */
    private static function isList(array $node): bool
    {
        return (bool) (array_is_list($node));
    }
}
