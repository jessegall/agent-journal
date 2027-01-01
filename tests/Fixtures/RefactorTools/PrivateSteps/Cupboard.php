<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\PrivateSteps;

use App\Engine\Domains\RootModel;
use Override;
use Spatie\LaravelData\Resource;

final class Cupboard extends RootModel
{
    public function repeat(): void
    {
        $this->repeatFrom($this->doors);
    }

    private function repeatFrom(int $doors): void
    {
        while ($doors > 0) {
            $this->number = $doors;
            $this->doors = 0;
        }
    }

    public function refresh(): void
    {
        $this->refreshFrom($this->doors);
    }

    private function refreshFrom(int $doors): void
    {
        $this->doors = 0;
        $this->number = $doors;
    }

    public static function create(string $ownerId, CupboardData $data): self
    {
        $cupboard = new self();
        $cupboard->setOwner($ownerId, 3);
        $cupboard->setValues($data);
        $cupboard->save();

        return $cupboard;
    }

    public function updateWith(CupboardData $data): void
    {
        if ($this->doors > 1) {
            $this->lock($data->title);
        }

        $this->save();
    }

    /**
     * Sets who owns the cupboard and how many doors it has.
     */
    private function setOwner(string $id, int $doors): void
    {
        $this->owner_id = $id;
        $this->doors = $doors;
    }

    /**
     * Sets the values of the cupboard.
     */
    private function setValues(CupboardData $values): void
    {
        $this->number = 1;
        $this->fillFromData($values);
    }

    /**
     * Locks the cupboard under its title.
     */
    private function lock(string $title): void
    {
        if ($title !== '') {
            $this->lock_name = $title;
        }

        $this->raise(new CupboardLocked($this->id));
    }

    #[Override]
    public function asResource(): Resource
    {
        return CupboardResource::from($this);
    }
}
