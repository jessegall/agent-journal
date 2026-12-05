<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Unit;

use Domain\Questions\QuestionsDomain;
use PHPUnit\Framework\TestCase;
use Tests\Support\Assertions\AssertsDomainDeclarations;

/**
 * The Questions domain describes itself, requires only the domains that were approved and exports its listed types.
 */
final class QuestionsDomainDeclarationTest extends TestCase
{
    use AssertsDomainDeclarations;

    public function test_it_describes_itself_requires_only_what_was_approved_and_exports_its_listed_types(): void
    {
        $this->assertDeclares(new QuestionsDomain(), [], [
            'AnswerQuestionCommand',
            'QuestionRequested',
            'QuestionAnswered',
            'QuestionNotificationKeys',
            'QuestionSummaryReader',
            'QuestionSummary',
            'ShownQuestion',
        ]);
    }
}
