<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelResources\Models;

use App\Support\Eloquent\JournalModel;

/**
 * A model that gives no Resource, which is listed. It is read as syntax only: PHP refuses to load it.
 */
final class Bulb extends JournalModel {}
