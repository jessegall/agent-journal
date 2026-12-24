<?php

declare(strict_types=1);

namespace Domain\Secrets;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Secrets\Models\Secret;
use Domain\Secrets\Support\SecretTokens;
use Override;

/**
 * Which secrets to read. A find gives them closed, without their value.
 *
 * @extends ResourceFilters<Secret>
 */
final readonly class SecretFilters extends ResourceFilters
{
    /**
     * By their name.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->byName());
    }

    /**
     * The secret the token stands for; none for a text that is no token, or has more in it.
     */
    public static function standingFor(string $token): self
    {
        $ids = Option::fromArraysValue(new SecretTokens()->tokensIn($token), $token)
            ->map(static fn (string $name): array => [RecordReference::fromText($name)->id])
            ->getOrElse([]);

        return self::all()->only($ids);
    }

    /**
     * Those of the user.
     */
    public function ownedBy(string $ownerId): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->forActorId($ownerId));
    }
}
