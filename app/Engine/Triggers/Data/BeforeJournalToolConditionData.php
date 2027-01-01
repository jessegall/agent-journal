<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Data;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Triggers\Attributes\TriggerInput;
use App\Engine\Triggers\Choices\JournalToolChoices;
use App\Engine\Triggers\Contracts\NamesMoment;
use App\Engine\Triggers\Enums\TriggerInputType;
use App\Engine\Triggers\JournalToolWords;
use Override;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * The tool of the journal that is held back.
 */
final class BeforeJournalToolConditionData extends TriggerConditionData implements NamesMoment
{
    public const string KEY = 'tool.before';

    /**
     * @param  string  $tool  the name of one tool, such as integration_actions_call
     */
    public function __construct(
        #[Regex('/\A[A-Za-z0-9_-]+\z/')]
        #[TriggerInput('core.triggers.fields.tool', TriggerInputType::Choice, choices: new Some(JournalToolChoices::class))]
        public readonly string $tool,
    ) {
        parent::__construct(self::KEY);
    }

    /**
     * {@inheritDoc}
     *
     * @return Option<string>
     */
    #[Override]
    public function summary(): Option
    {
        return new Some($this->tool);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function momentPrompt(): string
    {
        return __('core.prompts.before_tool', ['tool' => $this->tool]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function chips(): array
    {
        return [new TriggerChipData(JournalToolWords::of($this->tool))];
    }
}
