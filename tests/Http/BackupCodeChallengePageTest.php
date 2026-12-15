<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Pages\Login\BackupCodeChallengePage;
use Inertia\Testing\AssertableInertia;

#[PageTest(BackupCodeChallengePage::class)]
final class BackupCodeChallengePageTest extends EngineTestCase
{
    public function test_the_challenge_requests_its_code_and_links_the_second_way(): void
    {
        $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $this->get('/login/backup-code')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('login/CodeChallenge')
            ->where('codeField', 'recovery_code')
            ->where('switchHref', route('login.code'))
            ->where('confirmHref', route('login.code.store')));
    }
}
