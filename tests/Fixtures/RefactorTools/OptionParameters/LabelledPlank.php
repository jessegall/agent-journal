<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OptionParameters;

/**
 * A plank with a label.
 */
#[PlankLabel('Books', colours: ['red'])]
final class LabelledPlank
{
    /**
     * A label with its colours by place, one with null and one that leaves them out.
     *
     * @return list<PlankLabel>
     */
    public function labels(): array
    {
        return [
            new PlankLabel('Maps', ['blue', 'green']),
            new PlankLabel('Globes', null),
            new PlankLabel('Atlases'),
        ];
    }
}
