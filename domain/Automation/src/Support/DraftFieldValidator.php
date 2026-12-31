<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Data\ChosenActionData;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Data\EventTriggerData;
use Domain\Automation\Data\RepeatData;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Enums\CatchUp;
use Domain\Automation\Enums\Limit;
use Domain\Automation\Enums\RepeatType;
use Domain\Automation\Enums\TriggerType;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The fields a draft can hold, and what each one takes. A field may be left out, or be null to forget it.
 */
final readonly class DraftFieldValidator
{
    public function __construct(private Factory $validation) {}

    /**
     * The change with only the fields a draft has; refused when a value does not fit its field.
     *
     * @param  array<string, mixed>  $change
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function checked(array $change): array
    {
        return $this->validation->make($change, self::rules())->validate();
    }

    /**
     * What each field takes, by its path.
     *
     * @return array<string, list<mixed>>
     */
    private static function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:'.CreateAutomationData::TITLE_LIMIT],
            'limit' => ['nullable', Rule::enum(Limit::class)],
            'trigger' => ['array'],
            'trigger.type' => ['nullable', Rule::enum(TriggerType::class)],
            'trigger.localTime' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'trigger.timezone' => ['nullable', 'timezone:all_with_bc'],
            'trigger.repeat' => ['nullable', 'array'],
            'trigger.repeat.type' => ['nullable', Rule::enum(RepeatType::class)],
            'trigger.repeat.hours' => ['nullable', 'integer', 'between:1,'.RepeatData::HOURS_LIMIT],
            'trigger.repeat.minutes' => [
                'nullable',
                'integer',
                'between:'.RepeatData::MINUTES_MINIMUM.','.RepeatData::MINUTES_LIMIT,
            ],
            'trigger.repeat.days' => ['nullable', 'list'],
            'trigger.repeat.days.*' => ['integer', 'between:1,7', 'distinct'],
            'trigger.repeat.missedTimes' => ['nullable', Rule::enum(CatchUp::class)],
            'trigger.repeat.until' => ['nullable', 'date_format:Y-m-d'],
            'trigger.phrase' => ['nullable', 'string', 'max:'.SaidTriggerData::PHRASE_LIMIT],
            'trigger.actorId' => ['nullable', 'string', 'max:'.SaidTriggerData::ACTOR_LIMIT],
            'trigger.source' => ['nullable', 'ulid'],
            'trigger.key' => ['nullable', 'string', 'max:'.EventTriggerData::KEY_LIMIT],
            'trigger.subject' => ['nullable', 'string', 'max:'.EventTriggerData::SUBJECT_LIMIT],
            'trigger.condition' => ['nullable', 'array'],
            'trigger.target' => ['nullable', 'string', 'max:100'],
            'trigger.command' => ['nullable', 'string', 'max:'.CheckTriggerData::COMMAND_LIMIT, 'not_regex:/\x00/'],
            'trigger.everyMinutes' => ['nullable', 'integer', 'between:0,'.CheckTriggerData::MINUTES_LIMIT],
            'trigger.explanation' => ['nullable', 'string', 'max:'.CheckTriggerData::EXPLANATION_LIMIT],
            'action' => ['array'],
            'action.key' => ['nullable', 'string', 'max:'.ChosenActionData::KEY_LIMIT],
            'action.input' => ['nullable', 'array', 'max:30'],
            'action.input.*' => ['nullable', 'string', 'max:20000'],
            ...ServiceUseEditor::RULES,
        ];
    }
}
