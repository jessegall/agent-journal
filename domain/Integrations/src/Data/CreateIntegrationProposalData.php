<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * What an agent proposes: a service described by a spec, or a change to an integration there is, and why.
 */
final class CreateIntegrationProposalData extends CommandData
{
    /**
     * @param  string  $reason  one line for the user
     * @param  Option<string>  $openapi  the text of the spec; a change that only removes or renames needs none
     * @param  Option<string>  $integration  the id of the integration to change; none for a new one
     * @param  Option<string>  $name  the title of the spec when left out, and the name a changed integration has
     * @param  Option<string>  $address  where the service answers, when the spec does not say
     * @param  list<string>  $actions  the keys of the actions to offer; empty for all of them
     * @param  list<string>  $removeActions  the keys of the actions to take away from the integration it changes
     */
    public function __construct(
        #[Filled, Max(300)]
        public readonly string $reason,
        #[Filled]
        #[SensitiveParameter]
        public readonly Option $openapi = new None(),
        #[Max(26)]
        public readonly Option $integration = new None(),
        #[Max(80)]
        public readonly Option $name = new None(),
        #[Max(500), Regex('/\Ahttps:\/\/[^\s?#{}]+\z/')]
        public readonly Option $address = new None(),
        public readonly array $actions = [],
        public readonly array $removeActions = [],
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $reason
     * @param  string|Option<string>|null  $openapi
     * @param  string|Option<string>|null  $integration
     * @param  string|Option<string>|null  $name
     * @param  string|Option<string>|null  $address
     * @param  list<string>  $actions
     * @param  list<string>  $removeActions
     * @return static
     */
    public static function new(
        string $reason,
        #[SensitiveParameter]
        string|Option|null $openapi = null,
        string|Option|null $integration = null,
        string|Option|null $name = null,
        string|Option|null $address = null,
        array $actions = [],
        array $removeActions = [],
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * Every text of the agent, which may hold no key.
     *
     * @return list<string>
     */
    public function texts(): array
    {
        return [
            $this->reason,
            ...$this->openapi,
            ...$this->name,
            ...$this->address,
            ...$this->actions,
            ...$this->removeActions,
        ];
    }
}
