<?php

declare(strict_types=1);

namespace Domain\Profiles\Dtos;

use App\Agents\Enums\AccessType;
use App\Sessions\Data\StopCondition;
use Spatie\LaravelData\Dto;

final class ProposedStopCondition extends Dto
{
    public function __construct(public readonly StopCondition $condition) {}

    /** @param array<string, mixed> $proposal */
    public static function fromArray(array $proposal): self
    {
        $definition = $proposal + [
            'arguments' => [],
            'access' => [
                'read',
                'execute',
            ],
            'folder' => 'workspace',
            'timeout_seconds' => StopCondition::DEFAULT_SECONDS,
            'output_bytes' => StopCondition::OUTPUT_BYTES,
            'guidance' => '',
        ];

        if (isset($definition['key'])) {
            $definition['label'] ??= $definition['key'];
        }

        $definition['access_types'] = array_map(AccessType::from(...), $definition['access']);

        return new self(StopCondition::from($definition));
    }
}
