<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ConstructorParameters;

/**
 * A shelf with a label.
 */
#[ShelfLabel('Books', isBroad: true, colour: 'red')]
final class LabelledShelf
{
    /**
     * A label by place, and one that leaves the width out.
     *
     * @return list<ShelfLabel>
     */
    public function labels(): array
    {
        return [
            new ShelfLabel('Maps', true, 'blue'),
            new ShelfLabel('Atlases'),
        ];
    }
}
