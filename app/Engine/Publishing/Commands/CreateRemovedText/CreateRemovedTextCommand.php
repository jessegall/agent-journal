<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Commands\CreateRemovedText;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Publishing\Data\CreateRemovedTextData;
use App\Engine\Publishing\Resources\RemovedTextResource;

/**
 * Keeps that the actor removed a text agents get, in the transaction that removes it.
 *
 * @extends Command<RemovedTextResource>
 */
final readonly class CreateRemovedTextCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public CreateRemovedTextData $data) {}

    /**
     * The removal of the text of the key, kept for the actor who deleted it.
     */
    public static function ofKey(string $key): self
    {
        $data = CreateRemovedTextData::from(['key' => $key]);

        return new self($data);
    }
}
