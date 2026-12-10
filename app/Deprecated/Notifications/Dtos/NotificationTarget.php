<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Dtos;

use App\Deprecated\Support\Data\RecordIdentity;
use Spatie\LaravelData\Dto;

/**
 * The work a notification opens: a destination key, such as core.questions.question, and the id of the row it names.
 *
 * @deprecated
 */
final class NotificationTarget extends Dto
{
    public function __construct(public readonly string $key, public readonly string $id) {}

    /**
     * The target a record identity names: its type is the target's key.
     */
    public static function of(RecordIdentity $record): self
    {
        return new self($record->type, $record->id);
    }
}
