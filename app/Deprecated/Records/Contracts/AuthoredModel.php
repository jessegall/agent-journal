<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Contracts;

use Illuminate\Database\Eloquent\Model;
use App\Deprecated\Records\Contracts\AuthoredRecord;

/**
 * An authored record that is an Eloquent model, so its alias in the morph map and its key can be read from it; only a
 * model implements it.
 *
 * @mixin Model
 *
 * @deprecated
 */
interface AuthoredModel extends AuthoredRecord {}
