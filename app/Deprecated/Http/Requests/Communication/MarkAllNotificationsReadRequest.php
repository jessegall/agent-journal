<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Communication;

use App\Deprecated\Http\Requests\DataFormRequest;
use App\Deprecated\Notifications\Commands\MarkNotificationsRead\MarkNotificationsReadCommand;
use App\Deprecated\Notifications\Dtos\NotificationWatermark;
use Illuminate\Container\Attributes\Scoped;

/**
 * Marks every notification of the caller read up to the newest one their page showed.
 *
 * @extends DataFormRequest<NotificationWatermark>
 *
 * @deprecated
 */
#[Scoped]
final class MarkAllNotificationsReadRequest extends DataFormRequest
{
    public function command(): MarkNotificationsReadCommand
    {
        return new MarkNotificationsReadCommand($this->toData());
    }

    protected function dataClass(): string
    {
        return NotificationWatermark::class;
    }
}
