<?php

declare(strict_types=1);

namespace Tests\Support\Extensions;

use Illuminate\Contracts\Foundation\Application;

/**
 * Makes records of an extension that its commands cannot make from their rules alone, such as those in a rare state. A
 * class in a test folder of the package that implements it is found by itself.
 */
interface SeedsExtensionRecords
{
    /**
     * Makes the records while the owner of the journal acts, and gives the value for each part of an address the walk
     * cannot fill by itself, such as ['box-labels/colours/{colour}' => 'red'].
     *
     * @param  Application  $app
     * @return array<string, string>
     */
    public function seed(Application $app): array;
}
