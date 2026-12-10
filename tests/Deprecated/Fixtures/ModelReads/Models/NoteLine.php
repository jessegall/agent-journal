<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelReads\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A line of a note: it is not marked a root, so it is a child and may have no resolver.
 */
final class NoteLine extends Model {}
