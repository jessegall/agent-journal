<?php

declare(strict_types=1);

use App\Support\Data\RecordIdentity;
use Domain\Comments\Events\CommentPosted;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Comments with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    CommentPosted::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Comment::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new CommentPosted('comment', new RecordIdentity('documents.document', '01jd8x0g9m3qz6v4k2pr0p0se1')),
    ],
];
