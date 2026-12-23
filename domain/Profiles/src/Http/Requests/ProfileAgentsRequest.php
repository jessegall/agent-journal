<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class ProfileAgentsRequest extends ProfileRequest {}
