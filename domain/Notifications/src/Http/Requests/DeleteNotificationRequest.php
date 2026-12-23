<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Requests;

use App\Http\Requests\ActionRequest;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class DeleteNotificationRequest extends ActionRequest {}
