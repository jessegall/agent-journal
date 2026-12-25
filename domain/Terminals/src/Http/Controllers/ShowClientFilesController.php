<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use Domain\Terminals\Files\TerminalBundle;
use Illuminate\Http\JsonResponse;

/**
 * Answers the files the journal command runs, as the journal has them now, for a terminal whose user chose that it takes
 * them by itself. They are those of the public release and hold nothing of a user.
 */
final readonly class ShowClientFilesController
{
    public function __construct(private TerminalBundle $bundle) {}

    /**
     * Every file by its name in the client.
     */
    public function __invoke(): JsonResponse
    {
        return new JsonResponse(['files' => $this->bundle->contents()]);
    }
}
