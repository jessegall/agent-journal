<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Routes;

use Domain\Scripts\Tests\TestCase;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;

/**
 * The owner opens the built-in script examples.
 */
#[TestsRoute('GET', 'scripts.examples')]
final class ScriptTemplatesControllerExamplesGetTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['script_templates', 'profile_draft_edits', 'profile_drafts'];

    public function test_the_page_lists_the_built_in_examples(): void
    {
        $this->journal->owner()->get('scripts.examples')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('results.items.0.key', 'review-a-working-tree')
                ->where('results.items.0.href', route('scripts.example', ['example' => 'review-a-working-tree'], false))
                ->missing('target'));
    }

    public function test_another_user_is_refused(): void
    {
        $this->journal->owner()->user('Guest')->actAs('Guest')->get('scripts.examples')->assertForbidden();
    }
}
