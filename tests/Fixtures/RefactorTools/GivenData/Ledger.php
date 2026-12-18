<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\GivenData;

use App\Engine\Domains\RootModel;
use Override;
use Spatie\LaravelData\Resource;

final class Ledger extends RootModel
{
    public static function create(LedgerData $data): self
    {
        $ledger = new self();
        $ledger->number = 1;
        $ledger->status = LedgerStatus::from($data->status);
        $ledger->title = $data->title;
        $ledger->save();

        return $ledger;
    }

    public function rename(LedgerData $data): void
    {
        $this->title = $data->title;
        $this->save();
    }

    public function approve(LedgerData $data): void
    {
        $this->approved_title = $data->title;
        $this->status = LedgerStatus::from($data->status);
        $this->save();
    }

    #[Override]
    public function asResource(): Resource
    {
        return LedgerResource::from($this);
    }
}
