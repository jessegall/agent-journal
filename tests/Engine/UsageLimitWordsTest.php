<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Drivers\Accounts\UsageLimitWords;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UsageLimitWords::class)]
final class UsageLimitWordsTest extends EngineTestCase
{
    #[TestWith(['You’ve hit your session limit · resets 3:45pm (Europe/Amsterdam)'])]
    #[TestWith(["You've hit your Opus limit · resets 3pm"])]
    #[TestWith(['Claude AI usage limit reached|1735820000'])]
    #[TestWith(["You've hit your usage limit. Upgrade to Pro or try again at 3:04 PM."])]
    #[TestWith(['Rate limit reached for this model: Limit 30000, Used 29500.'])]
    #[TestWith(["You're out of extra usage · resets 3pm"])]
    #[TestWith(['Your credit balance is too low to access the API.'])]
    public function test_the_words_of_a_provider_about_a_used_up_account_are_recognised(string $words): void
    {
        $this->assertTrue(UsageLimitWords::areIn($words));
    }

    #[TestWith(['Context limit reached · /compact or /clear to continue'])]
    #[TestWith(['Selected model is at capacity.'])]
    #[TestWith(['Work is signed out. Sign in again.'])]
    #[TestWith(['The machine ran out of disk space for the project copy.'])]
    public function test_why_an_agent_stopped_for_another_reason_stays_as_it_is(string $words): void
    {
        $this->assertFalse(UsageLimitWords::areIn($words));
    }
}
