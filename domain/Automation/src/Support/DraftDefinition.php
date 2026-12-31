<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Attributes\RawData;
use App\Engine\Options\Option;
use Domain\Automation\Enums\Limit;
use Domain\Automation\Enums\TriggerType;

/**
 * What is known so far of an automation that is not finished: each field by its name, and none for what is still to be
 * filled in.
 */
final readonly class DraftDefinition
{
    /**
     * The fields each trigger is made with; the others stay known, for who changes back to their trigger.
     *
     * @var array<string, list<string>>
     */
    private const array TRIGGER_FIELDS = [
        TriggerType::Time->value => ['localTime', 'timezone', 'repeat'],
        TriggerType::Said->value => ['phrase', 'actorId', 'source'],
        TriggerType::Event->value => ['key', 'subject', 'source', 'condition'],
        TriggerType::Check->value => ['target', 'command', 'everyMinutes', 'explanation'],
    ];

    /**
     * @param  array<string, mixed>  $fields
     */
    public function __construct(
        #[RawData('a draft as it was filled in, not yet checked')]
        public array $fields = [],
    ) {}

    /**
     * The definition with only the given fields changed. One given as null is no longer known, and a list takes the
     * place of the list that was there.
     *
     * @param  array<string, mixed>  $change
     * @return self
     */
    public function with(array $change): self
    {
        return new self(self::merged($this->fields, $change));
    }

    /**
     * The name someone gave it; empty for none.
     */
    public function title(): string
    {
        return $this->textOf('title');
    }

    /**
     * How often it may run at most.
     */
    public function limit(): Limit
    {
        return Option::fromValue($this->textOf('limit'))->map(Limit::from(...))->getOrElse(Limit::None);
    }

    /**
     * What it waits for, once someone chose it.
     *
     * @return Option<TriggerType>
     */
    public function triggerType(): Option
    {
        return Option::fromValue($this->textOf('trigger.type'))->map(TriggerType::from(...));
    }

    /**
     * Whether it waits for this.
     */
    public function waitsFor(TriggerType $type): bool
    {
        return $this->textOf('trigger.type') === $type->value;
    }

    /**
     * The known fields of the trigger it has now.
     *
     * @return array<string, mixed>
     */
    public function trigger(): array
    {
        $known = $this->fields['trigger'] ?? [];

        foreach ($this->triggerType() as $type) {
            return array_intersect_key($known, array_flip(['type', ...self::TRIGGER_FIELDS[$type->value]]));
        }

        return [];
    }

    /**
     * What it does, once someone chose it.
     *
     * @return Option<string>
     */
    public function actionKey(): Option
    {
        return Option::fromValue($this->textOf('action.key'));
    }

    /**
     * The known values the action works with, of the fields it has.
     *
     * @param  list<string>  $names
     * @return array<string, string>
     */
    public function input(array $names): array
    {
        return array_intersect_key($this->fields['action']['input'] ?? [], array_flip($names));
    }

    /**
     * The integrations it uses.
     */
    public function services(): ServiceUseBag
    {
        return new ServiceUseBag($this->fields['integrations'] ?? []);
    }

    /**
     * The text of the field, written as trigger.phrase; empty while it is not known.
     */
    public function textOf(string $field): string
    {
        $value = data_get($this->fields, $field);

        if (is_scalar($value)) {
            return trim((string) $value);
        }

        return '';
    }

    /**
     * The fields with the change in them, level by level.
     *
     * @param  array<string, mixed>  $fields
     * @param  array<string, mixed>  $change
     * @return array<string, mixed>
     */
    private static function merged(array $fields, array $change): array
    {
        foreach ($change as $name => $value) {
            if ($value === null) {
                unset($fields[$name]);

                continue;
            }

            $fields[$name] = self::changed($fields[$name] ?? null, $value);
        }

        return $fields;
    }

    /**
     * The new value of a field: a group keeps what the change does not name, and anything else takes the place of what
     * was there.
     */
    private static function changed(mixed $before, mixed $value): mixed
    {
        if (! is_array($value) || array_is_list($value)) {
            return $value;
        }

        if (is_array($before)) {
            return self::merged($before, $value);
        }

        return self::merged([], $value);
    }
}
