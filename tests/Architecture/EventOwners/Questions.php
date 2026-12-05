<?php

declare(strict_types=1);

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Events\QuestionAnswerNoticeDelivered;
use Domain\Questions\Events\QuestionAnswerNoticeWritten;
use Domain\Questions\Events\QuestionAnswerRead;
use Domain\Questions\Events\QuestionRequested;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Questions with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    QuestionRequested::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Question::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new QuestionRequested('question', 'inbox', ActorReference::ofClass(Agent::class, 'asker'), ActorReference::ofClass(Agent::class, 'target')),
    ],
    QuestionAnswered::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Question::answer',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new QuestionAnswered('question', 'inbox', ActorReference::ofClass(Agent::class, 'agent')),
    ],
    QuestionAnswerNoticeWritten::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'QuestionAnswerNotice::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new QuestionAnswerNoticeWritten('notice', 'question', ActorReference::ofClass(Agent::class, 'agent')),
    ],
    QuestionAnswerRead::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'QuestionAnswerNotice::markRead',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new QuestionAnswerRead('notice', 'question'),
    ],
    QuestionAnswerNoticeDelivered::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'QuestionAnswerNotice::markDelivered',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new QuestionAnswerNoticeDelivered('notice', 'question'),
    ],
];
