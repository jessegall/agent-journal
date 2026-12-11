<?php

declare(strict_types=1);

namespace Tests\Fixtures\TraitInterfaces;

final class UnmarkedItem implements Labelled
{
    use UnmarkedLabel;
}
