<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Requests;

use App\Http\Requests\SettingRequest;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class TunnelsRequest extends SettingRequest {}
