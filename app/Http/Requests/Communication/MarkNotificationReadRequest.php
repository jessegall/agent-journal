<?php

declare(strict_types=1);

namespace App\Http\Requests\Communication;

use App\Http\Requests\DataFormRequest;
use App\Notifications\Commands\MarkNotificationsRead\MarkNotificationsReadCommand;
use App\Notifications\Dtos\NotificationReceiptReference;
use Illuminate\Container\Attributes\Scoped;

/**
 * Marks one notification receipt of the caller read.
 *
 * @extends DataFormRequest<NotificationReceiptReference>
 *
 * @deprecated
 */
#[Scoped]
final class MarkNotificationReadRequest extends DataFormRequest
{
    public function command(): MarkNotificationsReadCommand
    {
        return new MarkNotificationsReadCommand($this->toData());
    }

    protected function dataClass(): string
    {
        return NotificationReceiptReference::class;
    }
}
