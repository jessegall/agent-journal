<?php

declare(strict_types=1);

use Domain\Actors\ActorsDomain;
use Domain\Agents\AgentsDomain;
use Domain\Comments\CommentsDomain;
use Domain\Documents\DocumentsDomain;
use Domain\Inboxes\InboxesDomain;
use Domain\Memory\MemoryDomain;
use Domain\Notifications\NotificationsDomain;
use Domain\Chat\ChatDomain;
use Domain\Plans\PlansDomain;
use Domain\Profiles\ProfilesDomain;
use Domain\Projects\ProjectsDomain;
use Domain\Questions\QuestionsDomain;
use Domain\Reminders\RemindersDomain;
use Domain\Rules\RulesDomain;
use Domain\Scripts\ScriptsDomain;
use Domain\Skills\SkillsDomain;
use Domain\Tasks\TasksDomain;

/*
 * The domains built on the engine, listed by hand: a domain not listed here does not exist for the engine.
 */
return [
    ActorsDomain::class,
    AgentsDomain::class,
    InboxesDomain::class,
    ChatDomain::class,
    TasksDomain::class,
    PlansDomain::class,
    RulesDomain::class,
    NotificationsDomain::class,
    ProjectsDomain::class,
    CommentsDomain::class,
    RemindersDomain::class,
    SkillsDomain::class,
    ProfilesDomain::class,
    DocumentsDomain::class,
    QuestionsDomain::class,
    MemoryDomain::class,
    ScriptsDomain::class,
];
