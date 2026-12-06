<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Fixtures\DependedDomains;

use App\Domains\Attributes\DependsOn;
use Domain\Questions\QuestionsDomain;

/**
 * A listener that runs only while Questions is installed and on.
 */
#[DependsOn(QuestionsDomain::class)]
final class QuestionsListener {}
