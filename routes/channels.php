<?php

declare(strict_types=1);

use App\Http\Live\ViewerChannel;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
 * The private channel of each signed-in person: only they may join their own.
 */
Broadcast::channel(ViewerChannel::PATTERN, static fn (User $user, string $userId): bool => $user->getKey() === $userId);
