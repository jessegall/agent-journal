<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use Illuminate\Testing\TestResponse;

/**
 * Sends what the machine of a linked folder sends, with the key it has.
 */
trait PostsWithFolderKey
{
    use AllowsFolderAgents;

    /**
     * Posts the text with the key as the bearer value, as the machine does.
     */
    private function postWith(string $key, string $path, string $body = ''): TestResponse
    {
        $this->withExceptionHandling();

        return $this->call('POST', $path, server: [
            'HTTP_AUTHORIZATION' => "Bearer {$key}",
            'CONTENT_TYPE' => str_ends_with($path, '/end') ? 'application/json' : 'application/octet-stream',
        ], content: $body);
    }
}
