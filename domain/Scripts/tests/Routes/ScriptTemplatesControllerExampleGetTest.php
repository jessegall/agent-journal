<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Routes;

use Domain\Scripts\Tests\TestCase;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;

/**
 * The owner opens a built-in script example beside the list by its own address.
 */
#[TestsRoute('GET', 'scripts.example')]
final class ScriptTemplatesControllerExampleGetTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['script_templates', 'profile_draft_edits', 'profile_drafts'];

    public function test_the_example_in_the_address_is_shown_without_its_saved_template_actions(): void
    {
        $this->journal->owner()->get('scripts.example', ['example' => 'review-a-working-tree'])
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('target.key', 'review-a-working-tree')
                ->missing('target.rename')
                ->missing('target.remove'));
    }

    public function test_another_user_is_refused(): void
    {
        $guest = $this->journal->owner()->user('Guest')->actAs('Guest');

        $guest->get('scripts.example', ['example' => 'review-a-working-tree'])->assertForbidden();
    }
}
