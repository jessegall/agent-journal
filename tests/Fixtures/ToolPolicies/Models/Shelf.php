<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolPolicies\Models;

use App\Authorization\WithoutPolicy;

#[WithoutPolicy('Everyone moves a shelf.')]
final class Shelf {}
