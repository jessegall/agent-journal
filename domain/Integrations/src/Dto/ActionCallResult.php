<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Domain\Integrations\Data\ActionOutputData;
use Domain\Integrations\Data\WaitingChangeData;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Resources\IntegrationChangeResource;

/**
 * What came of an action an agent called: the answer of the service, the change that waits for the user, or why the
 * service did not do it. One of the three is there.
 */
final class ActionCallResult extends JournalDto
{
    /**
     * @param  Option<ActionOutputData>  $output
     * @param  Option<IntegrationChangeResource>  $change
     * @param  Option<ActionRefused>  $refusal
     */
    public function __construct(
        public readonly Option $output = new None(),
        public readonly Option $change = new None(),
        public readonly Option $refusal = new None(),
    ) {}

    /**
     * The service answered.
     */
    public static function ofOutput(ActionOutputData $output): self
    {
        return new self(output: new Some($output));
    }

    /**
     * The user decides first.
     */
    public static function ofChange(IntegrationChangeResource $change): self
    {
        return new self(change: new Some($change));
    }

    /**
     * The service refused it, or the agent lost the action meanwhile. It is no exception here, so the kept call stays.
     */
    public static function ofRefusal(ActionRefused $refusal): self
    {
        return new self(refusal: new Some($refusal));
    }

    /**
     * What the agent reads of the result: the answer of the service, or what waits for the user.
     *
     * @param  Closure(IntegrationChangeResource): WaitingChangeData  $waiting
     * @return array<string, mixed>|WaitingChangeData
     *
     * @throws ActionRefused
     */
    public function readBy(Closure $waiting): array|WaitingChangeData
    {
        foreach ($this->refusal as $refusal) {
            throw $refusal;
        }

        foreach ($this->change as $change) {
            return $waiting($change);
        }

        return [
            'external' => true,
            ...$this->output->get()->toArray(),
        ];
    }
}
