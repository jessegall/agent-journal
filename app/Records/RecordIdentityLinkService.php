<?php

declare(strict_types=1);

namespace App\Records;

use App\Actors\Contracts\IdentityLinkService;
use App\Bus\Contracts\CommandTransaction;
use App\Records\Models\Link;
use App\Support\Data\RecordIdentity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final readonly class RecordIdentityLinkService implements IdentityLinkService
{
    public function __construct(private LinkTypeRegistry $types, private CommandTransaction $transaction) {}

    public function link(Model $record, RecordIdentity $other): void
    {
        $this->transaction->assertRunning($record->getConnection());
        $this->types->requireRegistered($other->type);

        Link::createForKey($record, $other->type, $other->id);
    }

    public function linkedOfType(Model $record, string $type): array
    {
        $links = Link::query()->fromRecordToType($record, $type)
            ->get();

        $identities = $links->map(fn (Link $link) => new RecordIdentity(...$link->otherSideFrom($record)));

        return array_values($identities->all());
    }

    public function among(Builder $records, RecordIdentity $other): Builder
    {
        return LinkedRecords::linkedTo($records, $other->type, $other->id);
    }
}
