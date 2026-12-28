<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Enums\CallOutcome;
use Domain\Integrations\Enums\IntegrationChangeStatus;
use Domain\Integrations\Exceptions\ActionRefused;

/**
 * What came of a change that was sent.
 */
final class FinishIntegrationChangeData extends CommandData
{
    /**
     * @param  IntegrationChangeStatus  $outcome
     * @param  string  $output  what the service gave back, or why nothing came
     * @param  Option<CallOutcome>  $call  what came of the call of the service; none when nothing was sent
     * @param  bool  $isSignInRefused  whether the service turned the saved sign-in down
     */
    public function __construct(
        public readonly IntegrationChangeStatus $outcome,
        public readonly string $output,
        public readonly Option $call = new None(),
        public readonly bool $isSignInRefused = false,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  IntegrationChangeStatus  $outcome
     * @param  string  $output
     * @param  Option<CallOutcome>  $call
     * @param  bool  $isSignInRefused
     * @return static
     */
    public static function new(
        IntegrationChangeStatus $outcome,
        string $output,
        Option $call = new None(),
        bool $isSignInRefused = false,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * What came of a change the service answered.
     */
    public static function ofOutput(ActionOutputData $output): self
    {
        return self::new(IntegrationChangeStatus::Sent, $output->text, new Some($output->callOutcome()));
    }

    /**
     * What is known of a change whose request was lost with its worker: nothing.
     */
    public static function ofLost(): self
    {
        return self::ofRefusal(ActionRefused::unreachable());
    }

    /**
     * What came of a change that got no answer the agent may read.
     */
    public static function ofRefusal(ActionRefused $refused): self
    {
        return self::new($refused->outcome(), $refused->getMessage(), $refused->callOutcome(), $refused->isSignedOut());
    }
}
