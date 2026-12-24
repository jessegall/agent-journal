<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use Domain\Automation\Enums\TriggerType;
use Illuminate\Contracts\Support\Arrayable;
use Override;

/**
 * Supplies a check's generated name before validating a definition.
 */
trait NamesCheck
{
    /**
     * Fills an empty check title from the command.
     *
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    #[Override]
    public static function prepareForPipeline(array $properties): array
    {
        $name = $properties['title'] ?? '';

        if (! is_string($name) || trim($name) !== '') {
            return $properties;
        }

        $trigger = $properties['trigger'] ?? [];
        $isCheckInput = is_array($trigger)
            && in_array($trigger['type'] ?? '', [TriggerType::Check, TriggerType::Check->value], true);

        $command = match (true) {
            $trigger instanceof CheckTriggerData => $trigger->command,
            $isCheckInput => $trigger['command'] ?? '',
            default => '',
        };

        if (is_string($command) && trim($command) !== '') {
            $properties['title'] = CheckTriggerData::titleOf($command);
        }

        return $properties;
    }

    /**
     * Validates the definition with the same generated name the pipeline uses.
     *
     * @param  Arrayable<string, mixed>|array<string, mixed>  $payload
     * @return Arrayable<string, mixed>|array<string, mixed>
     */
    #[Override]
    public static function validate(Arrayable|array $payload): Arrayable|array
    {
        $values = $payload instanceof Arrayable ? $payload->toArray() : $payload;

        return parent::validate(self::prepareForPipeline($values));
    }
}
