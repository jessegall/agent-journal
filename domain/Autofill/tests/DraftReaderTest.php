<?php

declare(strict_types=1);

namespace Domain\Autofill\Tests;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Autofill\Support\DraftReader;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;

#[Tests(DraftReader::class)]
final class DraftReaderTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_without_an_account_drafting_is_off_with_a_link_to_the_accounts(): void
    {
        $reason = $this->app->make(DraftReader::class)->offReason()->get();

        $this->assertSame(__('autofill.drafting_off.text'), $reason->text);
        $this->assertSame(route('accounts.index'), $reason->link->href);
    }

    public function test_with_an_account_drafting_is_on(): void
    {
        $this->codexAccount('Work');

        $this->assertTrue($this->app->make(DraftReader::class)->offReason()->isEmpty());
    }
}
