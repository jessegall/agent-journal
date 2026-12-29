<?php

declare(strict_types=1);

namespace App\Engine\Records\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Handing over a record refused, with the refusal code a caller answers by.
 */
final class TransferRefused extends DomainRefusal
{
    /**
     * For a record that does not go from one actor to another this way, such as a task.
     */
    public static function fixed(string $record): self
    {
        return new self('transfer.fixed', __('core.engine.records.transfer_refused.fixed', ['record' => $record]));
    }

    /**
     * For a type no domain offers records of.
     */
    public static function unknownType(string $type): self
    {
        return new self('transfer.unknown_type', __('core.engine.records.transfer_refused.unknown_type', [
            'type' => $type,
        ]));
    }

    /**
     * For a name that is of no agent and no user.
     */
    public static function unknownReceiver(string $name): self
    {
        return new self('transfer.unknown', __('core.engine.records.transfer_refused.unknown', ['name' => $name]));
    }
}
