<?php

declare(strict_types=1);

namespace Tests\Engine\Sharing;

use App\Engine\Sharing\Commands\ForgetShareSecret\ForgetShareSecretCommand;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsSharedLinks;

#[TestSubject(ForgetShareSecretCommand::class)]
final class ForgetShareSecretTest extends EngineTestCase
{
    use SeedsSharedLinks;

    public function test_the_link_forgets_the_erased_reference_and_keeps_a_newer_one(): void
    {
        $seeded = $this->seededLink((string) Str::ulid(), ['key_reference' => 'seal-2']);

        $this->dispatch(new ForgetShareSecretCommand($seeded['link'], 'seal-1'));
        $this->assertDatabaseHas('shared_links', ['id' => $seeded['link'], 'key_reference' => 'seal-2']);

        $this->dispatch(new ForgetShareSecretCommand($seeded['link'], 'seal-2'));
        $this->assertDatabaseHas('shared_links', ['id' => $seeded['link'], 'key_reference' => null]);
    }
}
