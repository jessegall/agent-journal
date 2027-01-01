<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Texts\OneLine;
use App\Engine\Triggers\Attributes\TriggerInput;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Engine\Triggers\Enums\TriggerInputType;
use Domain\Integrations\Triggers\IntegrationAccountChoices;
use Domain\Integrations\Triggers\IntegrationActionChoices;
use Override;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The connected account whose actions are held back, all of them or one.
 */
final class BeforeIntegrationConditionData extends TriggerConditionData
{
    public const string KEY = 'integration.before';

    /**
     * @param  string  $account  the id of the account
     * @param  Option<string>  $action  the key of one action; none for every action
     */
    public function __construct(
        #[Required, Ulid]
        #[TriggerInput(
            'integrations.triggers.fields.account',
            TriggerInputType::Choice,
            choices: new Some(IntegrationAccountChoices::class),
            about: new Some('integrations.triggers.about.account'),
            isRecord: true,
        )]
        public readonly string $account,
        #[Max(160), Regex(OneLine::PATTERN)]
        #[TriggerInput(
            'integrations.triggers.fields.action',
            TriggerInputType::Choice,
            choices: new Some(IntegrationActionChoices::class),
            dependsOn: new Some('account'),
            about: new Some('integrations.triggers.about.action'),
            isRecord: true,
        )]
        public readonly Option $action = new None(),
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
        return $this->action;
    }
}
