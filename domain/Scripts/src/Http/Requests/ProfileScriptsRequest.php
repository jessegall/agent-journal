<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Requests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Profiles\Http\Requests\ProfileRequest;
use Domain\Profiles\ProfilesDomain;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final class ProfileScriptsRequest extends ProfileRequest {}
