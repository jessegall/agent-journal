<?php

declare(strict_types=1);

namespace Domain\Problems\Tests\Machinery;

use Domain\Problems\Http\Middleware\Support\ValidateProblemOwner;
use Domain\Problems\Tests\TestCase;
use Illuminate\Support\Facades\Route;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * A problems route lets the owner through and answers anyone else with a bare 403 that names no problem.
 */
#[TestsMachinery(ValidateProblemOwner::class)]
final class ValidateProblemOwnerTest extends TestCase
{
    use RefreshHookDatabase;

    private const string ROUTE = '/problem-owner-test';

    protected function setUp(): void
    {
        parent::setUp();

        Route::post(self::ROUTE, fn () => ['reached' => true])->middleware(['web', 'journal.user', 'journal.problem-owner']);
    }

    public function test_the_owner_passes(): void
    {
        $this->journal->owner();

        $this->post(self::ROUTE)->assertOk()->assertJson(['reached' => true]);
    }

    public function test_an_inbox_member_a_guest_and_another_user_are_refused(): void
    {
        $this->journal->owner()->user('Sam')->admitInboxMember('Sam')->user('Kim');

        $this->journal->actAsInboxMember('Sam');
        $this->post(self::ROUTE)->assertForbidden()->assertDontSee('reached');
        $this->journal->asGuest();
        $this->post(self::ROUTE)->assertForbidden();
        $this->journal->actAs('Kim');
        $this->post(self::ROUTE)->assertForbidden();
    }
}
