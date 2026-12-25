<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Support\GitLoginReader;
use Illuminate\Http\Response;

/**
 * Gives Git in a container the login of an account, as the lines Git reads.
 */
final readonly class RepositoryLoginResponder
{
    public function __construct(private GitLoginReader $logins) {}

    /**
     * The username and password lines, never kept on the way.
     */
    public function loginAt(string $host, KeyPermit $permit): Response
    {
        $login = $this->logins->loginAt($host, $permit);
        $body = "username={$login->username}\npassword={$login->password}\n";

        return new Response($body, 200, [
            'Content-Type' => 'text/plain',
            'Cache-Control' => 'no-store',
        ]);
    }
}
