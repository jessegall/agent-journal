<?php

declare(strict_types=1);

namespace Tests\Fixtures\SingleDomainUse\Books;

use Tests\Fixtures\SingleDomainUse\App\LabelProvider;
use Tests\Fixtures\SingleDomainUse\App\LabelPlace;

/**
 * Fills in the contracts for whoever reads them.
 */
final class BookLabels implements LabelPlace, LabelProvider {}
