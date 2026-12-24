<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use Domain\Automation\Support\AutomationNamer;
use Illuminate\Contracts\Support\Arrayable;
use Override;

/**
 * Lets the name of an automation be left out, as it then gets one from what it does.
 */
trait NamedByWork
{
    /**
     * An empty name in place of one that was left out.
     *
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    #[Override]
    public static function prepareForPipeline(array $properties): array
    {
        return [
            ...$properties,
            'title' => $properties['title'] ?? '',
        ];
    }

    /**
     * Validates the definition with the same empty name the pipeline uses.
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

    /**
     * The definition with a name: its own, or else one from the command it checks or from what it does.
     */
    public function named(AutomationNamer $names): static
    {
        if ($this->title !== '') {
            return $this;
        }

        $title = $this->trigger->check()
            ->map(static fn (CheckTriggerData $check): string => $check->defaultTitle())
            ->getOrCall(fn (): string => $names->nameFor($this->action->key, $this->action->input));

        return clone ($this, ['title' => $title]);
    }
}
