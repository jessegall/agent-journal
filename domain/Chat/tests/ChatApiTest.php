<?php

declare(strict_types=1);

namespace Domain\Chat\Tests;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Options\Some;
use Domain\Chat;
use Domain\Chat\Contracts;
use Domain\Chat\Exceptions\ChatStartRefused;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(Chat\ChatApi::class)]
final class ChatApiTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_profile_is_refused_while_no_domain_brings_profiles_and_no_chat_is_left(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');
        $profile = new Some(strtolower((string) Str::ulid()));
        $models = new CodexAccountProvider()->models();

        $this->assertThrows(
            fn (): mixed => $this->domain(Contracts\ChatApi::class)->createChat(
                $accountId,
                'Notes',
                $models->everyday()->key(),
                $models->lowestEffort()->key(),
                profile: $profile,
            ),
            ChatStartRefused::class,
        );
        $this->assertDatabaseCount('agents', 0);
        $this->assertDatabaseCount('inboxes', 0);
    }
}
