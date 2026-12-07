<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Contracts\WaitRequest;

final readonly class Timeout implements WaitRequest
{
    public function __construct(public int $seconds, public Action|Await $request) {}

    public function plan(WaitContext $context): WaitDefinition
    {
        $deadline = $context->deadline($this->seconds);

        if ($this->isAction()) {
            $action = $context->action($this->request);

            $input = [
                'action' => $action->fields(),
                'seconds' => $this->seconds,
            ];

            return $context->describe('timed-action', $input, $deadline);
        }

        $subject = $context->subject($this->request);

        $input = [
            ...$subject,
            'seconds' => $this->seconds,
        ];

        return $context->describe('timed-await', $input, $deadline, $this->request);
    }

    /** @phpstan-assert-if-true Action $this->request */
    private function isAction(): bool
    {
        return $this->request instanceof Action;
    }
}
