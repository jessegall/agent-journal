<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\DriverClasses;

final class Caller
{
    public function written(): string
    {
        return 'demo.stream';
    }

    public function built(string $program): string
    {
        return $program.'.stream';
    }

    public function described(): string
    {
        return 'The driver, such as demo.stream.';
    }

    public function named(): string
    {
        return StreamDriver::key();
    }
}
