<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Contracts;

/**
 * A domain that gives files of the repository made ahead of time.
 */
interface PregeneratedFileProvider
{
    /**
     * The files the domain makes ahead of time.
     *
     * @return list<class-string<PregeneratedFile>>
     */
    public function pregeneratedFiles(): array;
}
