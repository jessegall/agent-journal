<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OptionValues;

use App\Casts\OptionCast;
use App\Engine\Domains\RootModel;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

final class Shelf extends RootModel
{
    /**
     * Makes a shelf with its label, room and the time it closed.
     */
    public static function create(ShelfData $data): self
    {
        $shelf = new self();
        $room = new Some($data->room);

        $shelf->room = $room;
        $shelf->kind = new Some($data->kind);
        $shelf->label = Some::create($data->label);
        $shelf->closed_at = None::create();
        $shelf->note = Option::fromValue($data->note);
        $shelf->save();

        return $shelf;
    }

    /**
     * The shelf's data, as it was given.
     */
    public function data(): ShelfData
    {
        return ShelfData::from([
            'label' => new Some($this->label),
            'room' => None::create(),
            'kind' => $this->kind,
        ]);
    }

    /**
     * The label, when there is one.
     *
     * @return Option<string>
     */
    public function label(): Option
    {
        return new Some($this->label);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'label' => OptionCast::class,
            'closed_at' => OptionCast::class,
            'note' => OptionCast::class.':'.ShelfNote::class,
            'kind' => 'string',
        ];
    }
}
