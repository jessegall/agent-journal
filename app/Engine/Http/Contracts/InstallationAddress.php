<?php

declare(strict_types=1);

namespace App\Engine\Http\Contracts;

use App\Engine\Http;
use Illuminate\Container\Attributes\Bind;

/**
 * The journal's own public address, for links that leave the journal, such as one an agent hands to a person.
 */
#[Bind(Http\InstallationAddress::class)]
interface InstallationAddress
{
    /**
     * The full address of a named route at the journal's public address.
     *
     * @param  string  $name
     * @param  array<string, mixed>  $parameters
     * @return string
     */
    public function route(string $name, array $parameters = []): string;
}
