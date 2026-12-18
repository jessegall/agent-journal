<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ConstructorParameters;

/**
 * A shelf with a label.
 */
#[ShelfLabel('Books', colour: 'red')]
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
            new ShelfLabel('Maps', 'blue'),
            new ShelfLabel('Atlases'),
        ];
    }
}
