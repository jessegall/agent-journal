<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\PrivateSteps;

use App\Engine\Domains\RootModel;
use Override;
use Spatie\LaravelData\Resource;

final class Cupboard extends RootModel
{
    public static function create(string $ownerId, CupboardData $data): self
    {
        $cupboard = new self();
        $cupboard->owner_id = $ownerId;
        $cupboard->doors = 3;
        $cupboard->number = 1;
        $cupboard->fillFromData($data);
        $cupboard->save();

        return $cupboard;
    }

    public function updateWith(CupboardData $data): void
    {
        if ($this->doors > 1) {
            if ($data->title !== '') {
                $this->lock_name = $data->title;
            }
            $this->raise(new CupboardLocked($this->id));
        }

        $this->save();
    }

    #[Override]
    public function asResource(): Resource
    {
        return CupboardResource::from($this);
    }
}
