<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The access part of one profile's page.
 */
#[Scoped]
final class ProfileAccessRequest extends ProfileRequest {}
