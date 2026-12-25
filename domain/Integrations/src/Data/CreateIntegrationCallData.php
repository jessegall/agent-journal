<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\CallOutcome;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A call of an action as it is kept: who called what, where and what came of it, without anything that was sent or
 * answered.
 */
final class CreateIntegrationCallData extends CommandData
{
    /**
     * @param  string  $actorId
     * @param  string  $action  what the action is called
     * @param  CallOutcome  $outcome
     * @param  Option<string>  $inboxId  the chat the agent worked in
     * @param  bool  $isSignInRefused  whether the service turned the saved sign-in down
     */
    public function __construct(
        #[Ulid]
        public readonly string $actorId,
        public readonly string $action,
        public readonly CallOutcome $outcome,
        public readonly Option $inboxId = new None(),
        public readonly bool $isSignInRefused = false,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $actorId
     * @param  string  $action
     * @param  CallOutcome  $outcome
     * @param  Option<string>  $inboxId
     * @param  bool  $isSignInRefused
     * @return static
     */
    public static function new(
        string $actorId,
        string $action,
        CallOutcome $outcome,
        Option $inboxId = new None(),
        bool $isSignInRefused = false,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * Whether the call shows that the service takes the saved sign-in, or that it does not.
     */
    public function provesSignIn(): bool
    {
        return $this->isSignInRefused || $this->outcome->is(CallOutcome::Done);
    }
}
