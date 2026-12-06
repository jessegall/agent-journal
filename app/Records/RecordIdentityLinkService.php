<?php

declare(strict_types=1);

namespace App\Records;

use App\Actors\Contracts\IdentityLinkService;
use App\Bus\Contracts\CommandTransaction;
use App\Records\Models\Link;
use App\Resolvers\Records\LinkResolver;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final readonly class RecordIdentityLinkService implements IdentityLinkService
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private LinkResolver $link,

        // ----------[ Dependencies ]----------

        private LinkTypeRegistry $types,
        private CommandTransaction $transaction,

    ) {}

    public function link(Model $record, RecordIdentity $other): void
    {
        $this->transaction->assertRunning($record->getConnection());
        $this->types->requireRegistered($other->type);

        $existing = $this->link->touchingKey($record, $other->type, $other->id)->optional()->resolve();

        if ($existing->isEmpty()) {
            Link::createForKey($record, $other->type, $other->id);
        }
    }

    public function linkedOfType(Model $record, string $type): array
    {
        $links = $this->link->fromRecordToType($record, $type)->many()->resolve();

        $identities = $links->map(fn (Link $link) => new RecordIdentity(...$link->otherSideFrom($record)));

        return array_values($identities->all());
    }

    public function among(Builder $records, RecordIdentity $other): Builder
    {
        return LinkedRecordQuery::linkedTo($records, $other->type, $other->id);
    }
}
