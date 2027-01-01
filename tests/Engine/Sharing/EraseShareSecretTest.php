<?php

declare(strict_types=1);

namespace Tests\Engine\Sharing;

use App\Engine\Sharing\Jobs\EraseShareSecret;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsSharedLinks;

#[TestSubject(EraseShareSecret::class)]
final class EraseShareSecretTest extends EngineTestCase
{
    use SeedsSharedLinks;

    public function test_the_link_forgets_its_key_only_once_it_is_erased(): void
    {
        $secrets = $this->fakeSecrets();
        $reference = $secrets->seal('the key', 'shared-link:test:1');
        $seeded = $this->seededLink((string) Str::ulid(), ['key_reference' => $reference]);

        $this->app->call([new EraseShareSecret($seeded['link'], $reference), 'handle']);

        $this->assertSame(0, $secrets->count());
        $this->assertDatabaseHas('shared_links', ['id' => $seeded['link'], 'key_reference' => null]);
    }
}
