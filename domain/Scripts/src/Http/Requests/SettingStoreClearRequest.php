<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Requests;

use App\Http\Requests\SettingRequest;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class SettingStoreClearRequest extends SettingRequest {}
