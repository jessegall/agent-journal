<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class SkillCommentsRequest extends SkillRequest {}
