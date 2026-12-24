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
 * What an agent proposes: a service described by a spec, which of its actions to offer, and why.
 */
final class CreateIntegrationProposalData extends CommandData
{
    /**
     * @param  string  $reason  one line for the user
     * @param  string  $openapi  the text of the spec
     * @param  Option<string>  $name  the title of the spec when left out
     * @param  Option<string>  $address  where the service answers, when the spec does not say
     * @param  list<string>  $actions  the keys of the actions to offer; empty for all of them
     */
    public function __construct(
        #[Filled, Max(300)]
        public readonly string $reason,
        #[Filled]
        #[SensitiveParameter]
        public readonly string $openapi,
        #[Max(80)]
        public readonly Option $name = new None(),
        #[Max(500), Regex('/\Ahttps:\/\/[^\s?#{}]+\z/')]
        public readonly Option $address = new None(),
        public readonly array $actions = [],
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $reason
     * @param  string  $openapi
     * @param  string|Option<string>|null  $name
     * @param  string|Option<string>|null  $address
     * @param  list<string>  $actions
     * @return static
     */
    public static function new(
        string $reason,
        #[SensitiveParameter]
        string $openapi,
        string|Option|null $name = null,
        string|Option|null $address = null,
        array $actions = [],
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
        return [$this->reason, $this->openapi, ...$this->name, ...$this->address, ...$this->actions];
    }
}
