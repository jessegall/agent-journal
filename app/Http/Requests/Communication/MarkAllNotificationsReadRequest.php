<?php

declare(strict_types=1);

namespace App\Http\Requests\Communication;

use App\Http\Requests\DataFormRequest;
use App\Notifications\Commands\MarkNotificationsRead\MarkNotificationsReadCommand;
use App\Notifications\Dtos\NotificationWatermark;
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
