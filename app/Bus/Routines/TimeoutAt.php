<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Contracts\WaitRequest;
use DateTimeImmutable;

final readonly class TimeoutAt implements WaitRequest
{
    public function __construct(public DateTimeImmutable $deadlineAt, public Await $request) {}

    public function plan(WaitContext $context): WaitDefinition
    {
        $subject = $context->subject($this->request);
        $utc = $context->utc($this->deadlineAt);

        $input = [
            ...$subject,
            'deadline' => $utc,
        ];

        return $context->describe('await', $input, $this->deadlineAt, $this->request);
    }
}
