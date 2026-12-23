<?php

declare(strict_types=1);

namespace Domain\Secrets\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Attributes\PlaceholderKey;
use App\Engine\Instructions\Contracts\InstructionPlaceholder;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Secrets\Models\Secret;
use Domain\Secrets\Support\SharedSecretReader;
use Override;

/**
 * The secrets shared with the agent, each with its name and its token.
 */
#[PlaceholderKey('secrets.shared')]
final readonly class SharedSecretsPlaceholder implements InstructionPlaceholder
{
    public function __construct(private SharedSecretReader $shared) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function description(): string
    {
        return __('secrets.instructions.placeholders.shared');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function valueFor(Actor $actor): Option
    {
        $lines = [];

        foreach (Secret::query()->byName()->findMany($this->shared->idsFor($actor->actorId())) as $secret) {
            $lines[] = "- {$secret->name}: `{$secret->token()}`";
        }

        if ($lines === []) {
            return new None();
        }

        return new Some(__('secrets.instructions.shared')."\n\n".implode("\n", $lines));
    }
}
