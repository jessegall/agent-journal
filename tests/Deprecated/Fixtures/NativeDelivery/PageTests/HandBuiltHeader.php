<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\PageTests;

use Illuminate\Http\Request;
use Inertia\Support\Header;
use Tests\TestCase;

final readonly class HandBuiltHeader
{
    public function partialReload(TestCase $test): void
    {
        $headers = [];
        $headers['X-Inertia'] = 'true';
        $partial = Header::PARTIAL_ONLY;

        $test->withHeaders([...$headers, $partial => 'history'])->get('/chats/1');
    }

    public function versionOnRequest(Request $request): Request
    {
        $request->headers->set('x-inertia-version', 'stale');

        return $request;
    }
}
