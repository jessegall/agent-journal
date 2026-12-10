<?php

declare(strict_types=1);

namespace Tests\Fixtures\TraitInterfaces;

final class MarkedItem implements Labelled
{
    use MarkedLabel;
}
