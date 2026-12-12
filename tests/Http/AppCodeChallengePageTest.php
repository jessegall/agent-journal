<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Pages\Login\AppCodeChallengePage;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

#[Tests(AppCodeChallengePage::class)]
final class AppCodeChallengePageTest extends EngineTestCase
{
    public function test_the_challenge_requests_its_code_and_links_the_second_way(): void
    {
        User::createFirst('Ada', 'Lovelace', 'ada@example.com', 'secret-words');

        $this->get('/login/code')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('login/CodeChallenge')
            ->where('codeField', 'code')
            ->where('switchHref', route('login.backup-code'))
            ->where('confirmHref', route('login.code.store')));
    }
}
