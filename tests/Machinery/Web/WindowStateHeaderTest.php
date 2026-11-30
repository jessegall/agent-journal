<?php

declare(strict_types=1);

namespace Tests\Machinery\Web;

use App\Web\WindowStateHeader;
use Domain\Chat\ChatDomain;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

#[TestsMachinery(WindowStateHeader::class)]
final class WindowStateHeaderTest extends TestCase
{
    public function test_a_page_reads_only_its_header_fields(): void
    {
        $request = Request::create('/?window[chat.conversation][dock]=wrong');
        $request->headers->set(WindowStateHeader::ACTIVE, 'chat.conversation');
        $request->headers->set(WindowStateHeader::STATE, $this->encode([
            ['instance' => 'chat.conversation', 'fields' => ['dock' => 'page-2'], 'slots' => []],
        ]));

        $state = $this->app->make(WindowStateHeader::class)->read($request);

        $this->assertSame('chat.conversation', $state->active);
        $this->assertSame(['dock' => 'page-2'], $state->stateFor('chat.conversation')->fields);
    }

    public function test_one_invalid_entry_refuses_the_snapshot(): void
    {
        $request = Request::create('/');
        $request->headers->set(WindowStateHeader::STATE, $this->encode([
            ['instance' => 'chat.conversation', 'fields' => ['undeclared' => 'x'], 'slots' => []],
        ]));
        $this->expectException(ValidationException::class);

        $this->app->make(WindowStateHeader::class)->read($request);
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    /** @param list<array<string, mixed>> $entries */
    private function encode(array $entries): string
    {
        return rtrim(strtr(base64_encode(json_encode($entries, JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
    }
}
