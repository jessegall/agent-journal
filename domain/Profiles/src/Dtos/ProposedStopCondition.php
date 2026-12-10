<?php

declare(strict_types=1);

namespace Domain\Profiles\Dtos;

use App\Deprecated\Sessions\Data\StopCondition;
use App\Deprecated\Shell\Enums\ShellAccess;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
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

        if (self::hasConditionKey($definition)) {
            $definition['label'] ??= $definition['key'];
        }

        $definition['access_types'] = array_map(ShellAccess::from(...), $definition['access']);

        return new self(StopCondition::from($definition));
    }

    /** @param  array<array-key, mixed>  $definition */
    private static function hasConditionKey(array $definition): bool
    {
        return isset($definition['key']);
    }
}
