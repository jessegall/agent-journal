<?php

declare(strict_types=1);

namespace Domain\Secrets\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Secrets\Data\SecretChoiceData;
use Domain\Secrets\Models\Secret;
use Override;

/**
 * Reads the secrets of the viewer by their names, at most a hundred.
 *
 * @implements PageResolver<list<SecretChoiceData>>
 */
final readonly class SecretChoicesResolver implements PageResolver
{
    /**
     * The most secrets the list shows.
     */
    private const int SHOWN_LIMIT = 100;

    public function __construct(private CurrentActor $current) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): array
    {
        $secrets = Secret::query()->forActor($this->current->actor())->byName()->limit(self::SHOWN_LIMIT)->get();

        return array_values(SecretChoiceData::collect($secrets->all()));
    }
}
