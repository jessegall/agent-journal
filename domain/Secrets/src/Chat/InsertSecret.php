<?php

declare(strict_types=1);

namespace Domain\Secrets\Chat;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Data\PageComponentData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ComposerInsertion;
use Override;

/**
 * The lock in the message field, which puts the token of a secret in the message.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class InsertSecret implements ComposerInsertion
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/menu/SecretMenu');
    }
}
