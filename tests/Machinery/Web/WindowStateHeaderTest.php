<?php

declare(strict_types=1);

namespace Tests\Machinery\Web;

use App\Web\WindowStateHeader;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

#[TestsMachinery(WindowStateHeader::class)]
final class WindowStateHeaderTest extends TestCase
{
    public function test_a_window_reads_only_its_header_fields(): void
    {
        $request = Request::create('/?window[connections.file][path]=wrong');
        $request->headers->set(WindowStateHeader::ACTIVE, 'connections.file~abcdef123456');
        $request->headers->set(WindowStateHeader::STATE, $this->encode([
            ['instance' => 'connections.file', 'fields' => ['path' => 'main.php'], 'slots' => []],
            ['instance' => 'connections.file~abcdef123456', 'fields' => ['path' => 'café.php'], 'slots' => []],
        ]));

        $state = $this->app->make(WindowStateHeader::class)->read($request);

        $this->assertSame('connections.file~abcdef123456', $state->active);
        $this->assertSame(['path' => 'main.php'], $state->stateFor('connections.file')->fields);
        $this->assertSame(['path' => 'café.php'], $state->stateFor('connections.file~abcdef123456')->fields);
    }

    public function test_one_invalid_entry_refuses_the_snapshot(): void
    {
        $request = Request::create('/');
        $request->headers->set(WindowStateHeader::STATE, $this->encode([
            ['instance' => 'connections.file', 'fields' => ['path' => 'main.php'], 'slots' => []],
            ['instance' => 'connections.file~abcdef123456', 'fields' => ['undeclared' => 'x'], 'slots' => []],
        ]));
        $this->expectException(ValidationException::class);

        $this->app->make(WindowStateHeader::class)->read($request);
    }

    /** @param list<array<string, mixed>> $entries */
    private function encode(array $entries): string
    {
        return rtrim(strtr(base64_encode(json_encode($entries, JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
    }
}
