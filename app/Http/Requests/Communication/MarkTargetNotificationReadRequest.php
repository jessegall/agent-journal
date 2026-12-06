<?php

declare(strict_types=1);

namespace App\Http\Requests\Communication;

use App\Http\Requests\DataFormRequest;
use App\Notifications\Commands\MarkTargetNotificationRead\MarkTargetNotificationReadCommand;
use App\Notifications\Dtos\NotificationTarget;
use Illuminate\Container\Attributes\Scoped;

/**
 * The viewer marks read its notifications that lead to one target, named by the target's key and id.
 *
 * @extends DataFormRequest<NotificationTarget>
 */
#[Scoped]
final class MarkTargetNotificationReadRequest extends DataFormRequest
{
    public function command(): MarkTargetNotificationReadCommand
    {
        return new MarkTargetNotificationReadCommand($this->toData());
    }

    protected function dataClass(): string
    {
        return NotificationTarget::class;
    }
}
