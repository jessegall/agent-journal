<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OptionParameters;

use App\Engine\Options\Some;
use App\Engine\Options\None;
/**
 * A plank with a label.
 */
#[PlankLabel('Books', colours: new Some(['red']))]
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
            new PlankLabel('Maps', new Some(['blue', 'green'])),
            new PlankLabel('Globes', new None()),
            new PlankLabel('Atlases'),
        ];
    }
}
