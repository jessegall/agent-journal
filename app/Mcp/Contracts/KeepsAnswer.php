<?php

declare(strict_types=1);

namespace App\Mcp\Contracts;

use Laravel\Mcp\Request;

/**
 * A tool that keeps what the agent answered to its question, such as in a log.
 */
interface KeepsAnswer extends Confirmable
{
    /**
     * Keeps the answer, once the confirmed call went through.
     */
    public function keepAnswer(Request $request, string $answer): void;
}
