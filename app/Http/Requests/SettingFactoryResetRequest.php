<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Bus\Attributes\PasswordRequired;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
#[PasswordRequired('core.pages.settings.danger.factory_reset.title')]
final class SettingFactoryResetRequest extends SettingRequest {}
