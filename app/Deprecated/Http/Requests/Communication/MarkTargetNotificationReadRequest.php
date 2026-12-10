<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Communication;

use App\Deprecated\Http\Requests\DataFormRequest;
use App\Deprecated\Notifications\Commands\MarkNotificationsRead\MarkNotificationsReadCommand;
use App\Deprecated\Notifications\Dtos\NotificationTarget;
use Illuminate\Container\Attributes\Scoped;

/**
 * The viewer marks read its notifications that lead to one target, named by the target's key and id.
 *
 * @extends DataFormRequest<NotificationTarget>
 *
 * @deprecated
 */
#[Scoped]
final class MarkTargetNotificationReadRequest extends DataFormRequest
{
    public function command(): MarkNotificationsReadCommand
    {
        return new MarkNotificationsReadCommand($this->toData());
    }

    protected function dataClass(): string
    {
        return NotificationTarget::class;
    }
}
