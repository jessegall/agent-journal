<?php

declare(strict_types=1);

namespace App\Mcp\Support;

use App\Mcp\Dtos\RecordedContract;
use App\Mcp\Enums\DiscoveryProfile;
use App\Mcp\Servers\JournalServer;
use App\States\Engine\Enums\RefusalCode;
use Laravel\Mcp\Enums\ProtocolVersion;
use PhpOption\Option;

final readonly class ContractSnapshot
{
    public const string PATH = 'resources/mcp/contract-v1.json';

    private const int JSON_FLAGS = JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

    public function __construct(private McpCatalogue $catalogue) {}

    public function render(): string
    {
        $profiles = [];

        foreach (DiscoveryProfile::cases() as $profile) {
            $profiles[$profile->value] = $this->catalogue->toolDefinitionsFor($profile->toolClasses());
        }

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

    /**
     * @return list<string>
     */
    public function differences(string $recorded, string $current): array
    {
        $before = RecordedContract::from(json_decode($recorded, true, flags: JSON_THROW_ON_ERROR));
        $after = RecordedContract::from(json_decode($current, true, flags: JSON_THROW_ON_ERROR));

        $changes = $this->changedDeclarations($before, $after);

        $oldProfiles = $before->profiles;
        $newProfiles = $after->profiles;

        $profiles = $this->profileNames($before, $after);

        foreach ($profiles as $profile) {
            $oldTools = Option::fromArraysValue($oldProfiles, $profile)->getOrElse([]);
            $newTools = Option::fromArraysValue($newProfiles, $profile)->getOrElse([]);
            $tools = $this->changedFields($oldTools, $newTools);

            foreach ($tools as $tool) {
                $changes[] = $profile.'/'.$tool;
            }
        }

        return $changes;
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return list<string>
     */
    private function changedFields(array $before, array $after): array
    {
        $fields = array_unique([...array_keys($before), ...array_keys($after)]);

        $changed = array_filter(
            $fields,
            fn (string $name) => json_encode($before[$name] ?? null, self::JSON_FLAGS)
                !== json_encode($after[$name] ?? null, self::JSON_FLAGS),
        );

        return array_values($changed);
    }

    private static function sorted(mixed $node): mixed
    {
        if (! is_array($node)) {
            return $node;
        }

        if (! array_is_list($node)) {
            ksort($node, SORT_STRING);
        }

        return array_map(self::sorted(...), $node);
    }

    /** @return list<string> */
    private function changedDeclarations(RecordedContract $before, RecordedContract $after): array
    {
        $beforeFields = $before->topLevelFields();
        $afterFields = $after->topLevelFields();
        $fields = $this->changedFields($beforeFields, $afterFields);
        $resources = $this->changedFields($before->resources, $after->resources);

        return [
            ...$fields,
            ...$resources,
        ];
    }

    /** @return array<int, string> */
    private function profileNames(RecordedContract $before, RecordedContract $after): array
    {
        $oldProfiles = array_keys($before->profiles);
        $newProfiles = array_keys($after->profiles);

        return array_unique([...$oldProfiles, ...$newProfiles]);
    }

    /** @return array<int, string> */
    private function protocolVersions(): array
    {
        $supported = ProtocolVersion::serverSupported();
        $initialize = ProtocolVersion::initializeSupported();

        return array_unique([...$supported, ...$initialize]);
    }
}
