<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Pages\Setups\FirstAccount\CodeSetupPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CodeSetupPage::class)]
final class CodeSetupPageTest extends EngineTestCase
{
    public function test_a_journal_with_a_code_asks_for_it_before_the_first_account(): void
    {
        config(['journal.setup_code' => 'the-code']);

        $this->get('/setup/code')->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('setups/Code')
            ->where('saveHref', route('setup.code.store')));
    }

    public function test_a_journal_without_a_code_goes_on_to_the_next_step(): void
    {
        config(['journal.setup_code' => '']);

        $this->get('/setup/code')->assertRedirect();
    }
}
