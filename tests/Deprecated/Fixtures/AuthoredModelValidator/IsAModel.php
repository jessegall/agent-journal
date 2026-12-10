<?php

declare(strict_types=1);

namespace Tests\Fixtures\AuthoredModelValidator;

use App\Records\Contracts\AuthoredModel;
use Illuminate\Database\Eloquent\Model;

abstract class IsAModel extends Model implements AuthoredModel {}
