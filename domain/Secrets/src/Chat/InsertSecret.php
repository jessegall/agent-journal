<?php

declare(strict_types=1);

namespace Domain\Secrets\Chat;

use App\Engine\Actors\CurrentActor;
use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ComposerInsertion;
use Domain\Secrets\Models\Secret;
use Override;

/**
 * The lock in the message field, which puts the token of a secret in the message.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class InsertSecret implements ComposerInsertion
{
    /**
     * The most secrets of a user that are named in messages.
     */
    private const int NAMED_LIMIT = 500;

    public function __construct(private CurrentActor $current) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/menu/SecretMenu');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function names(): array
    {
        $names = [];

        foreach ($this->current->acting() as $viewer) {
            foreach (Secret::query()->forActor($viewer)->byName()->limit(self::NAMED_LIMIT)->get() as $secret) {
                $names[$secret->token()] = $secret->name;
            }
        }

        return $names;
    }
}
