<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ModelAttributeDefaults;

/**
 * A model whose create() gives a new row a case of the enum its state is cast to and an empty Option.
 */
final class Bin extends RootModel
{
    protected function casts(): array
    {
        return [
            'state' => BinState::class,
            'opened_at' => OptionCast::class,
        ];
    }

    /**
     * A new bin, closed and never opened.
     */
    public static function create(string $label): self
    {
        $bin = new self();
        $bin->label = $label;
        $bin->state = BinState::Closed;
        $bin->opened_at = None::create();
        $bin->save();

        return $bin;
    }
}
