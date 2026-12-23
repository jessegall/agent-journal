<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class NotificationShowRequest extends NotificationRequest {}
