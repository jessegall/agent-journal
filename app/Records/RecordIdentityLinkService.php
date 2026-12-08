<?php

declare(strict_types=1);

namespace App\Records;

use App\Actors\Contracts\IdentityLinkService;
use App\Bus\Contracts\CommandTransaction;
use App\Models\Support\LinkCondition;
use App\Records\Models\Link;
use App\Resolvers\Records\KeyedLinkResolver;
use App\Resolvers\Records\TypedLinkResolver;
use App\Support\Data\RecordIdentity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final readonly class RecordIdentityLinkService implements IdentityLinkService
{
    public function __construct(
        private LinkTypeRegistry $types,
        private CommandTransaction $transaction,
    ) {}

    public function link(Model $record, RecordIdentity $other): void
    {
        $this->transaction->assertRunning($record->getConnection());
        $this->types->requireRegistered($other->type);

        $isLinked = KeyedLinkResolver::between($record, $other)->resolve()->isNotEmpty();

        if (! $isLinked) {
            Link::createForKey($record, $other->type, $other->id);
        }
    }

    public function linkedOfType(Model $record, string $type): array
    {
        $links = TypedLinkResolver::from($record, $type)->resolve();

        $identities = $links->map(fn (Link $link) => new RecordIdentity(...$link->otherSideFrom($record)));

        return [...$identities];
    }

    public function among(Builder $records, RecordIdentity $other): Builder
    {
        return LinkCondition::linkedTo($records, $other->type, $other->id);
    }
}
