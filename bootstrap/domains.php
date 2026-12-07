<?php

declare(strict_types=1);
use Domain\Chat\ChatDomain;
use Domain\Comments\CommentsDomain;
use Domain\Documents\DocumentsDomain;
use Domain\Integrations\IntegrationsDomain;
use Domain\Memory\MemoryDomain;
use Domain\Plans\PlansDomain;
use Domain\Problems\ProblemsDomain;
use Domain\Profiles\ProfilesDomain;
use Domain\Questions\QuestionsDomain;
use Domain\Reminders\RemindersDomain;
use Domain\Reporting\ReportingDomain;
use Domain\Rules\RulesDomain;
use Domain\Scripts\ScriptsDomain;
use Domain\Sequences\SequencesDomain;
use Domain\Tasks\TasksDomain;

return [
    ScriptsDomain::class,
    ProfilesDomain::class,
    CommentsDomain::class,
    TasksDomain::class,
    PlansDomain::class,
    DocumentsDomain::class,
    ChatDomain::class,
    MemoryDomain::class,
    RulesDomain::class,
    SequencesDomain::class,
    QuestionsDomain::class,
    RemindersDomain::class,
    IntegrationsDomain::class,
    ReportingDomain::class,
    ProblemsDomain::class,
];
