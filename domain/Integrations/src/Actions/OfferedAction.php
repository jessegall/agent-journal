<?php

declare(strict_types=1);

namespace Domain\Integrations\Actions;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Data\IntegrationActionData;
use Domain\Integrations\Data\IntegrationDefinitionData;
use Domain\Integrations\Data\OfferedActionData;
use Domain\Integrations\Support\OutsideText;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * An action an agent may use right now, with everything its request needs of the account.
 */
final class OfferedAction extends JournalDto
{
    /**
     * @param  string  $accountId
     * @param  string  $service  the name of the service
     * @param  IntegrationDefinitionData  $definition
     * @param  IntegrationActionData  $action
     * @param  bool  $needsApproval  whether the owner of the account allows each request
     * @param  Option<string>  $tokenName  what the sign-in calls the one token that is sealed; none for a whole sign-in
     */
    public function __construct(
        #[Ulid]
        public readonly string $accountId,
        public readonly string $service,
        public readonly IntegrationDefinitionData $definition,
        public readonly IntegrationActionData $action,
        public readonly bool $needsApproval,
        public readonly Option $tokenName = new None(),
    ) {}

    /**
     * The same action without a request for approval: its owner allowed all of it where the agent works.
     */
    public function withoutApproval(): self
    {
        return clone ($this, ['needsApproval' => false]);
    }

    /**
     * The same action, which waits for its owner each time.
     */
    public function withApproval(): self
    {
        return clone ($this, ['needsApproval' => true]);
    }

    /**
     * The name agents and profiles know the action by.
     */
    public function reference(): string
    {
        return new ActionReference($this->accountId, $this->action->version, $this->action->key)->text();
    }

    /**
     * Whether its service, its label or what it does holds the words; without words every action does.
     *
     * @param  Option<string>  $words
     * @return bool
     */
    public function matches(Option $words): bool
    {
        $texts = [$this->service, $this->action->label, $this->action->key, ...$this->action->description];

        return OutsideText::holds(implode(' ', $texts), $words);
    }

    /**
     * The action as an agent finds it, without anything of its request: its name, what the service calls it, and whether
     * its owner allows each request.
     *
     * @return OfferedActionData
     */
    public function facts(): OfferedActionData
    {
        return OfferedActionData::from([
            'action' => $this->reference(),
            'service' => $this->service,
            'label' => $this->action->label,
            'description' => $this->action->description->getOrElse($this->action->label),
            'needsApproval' => $this->needsApproval,
        ]);
    }
}
