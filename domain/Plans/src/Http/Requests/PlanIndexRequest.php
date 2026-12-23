<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class PlanIndexRequest extends PlanRequest {}
