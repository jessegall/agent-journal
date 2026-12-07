<?php

declare(strict_types=1);

namespace App\Http\Requests\Communication;

use App\Notifications\Commands\MarkNotificationsRead\MarkNotificationsReadCommand;
use App\Notifications\Dtos\NotificationWatermark;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

#[Scoped]
final class MarkAllNotificationsReadRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'through' => [
                'required',
                'integer',
                'min:0',
            ],
        ];
    }

    public function command(): MarkNotificationsReadCommand
    {
        return new MarkNotificationsReadCommand(new NotificationWatermark($this->integer('through')));
    }
}
