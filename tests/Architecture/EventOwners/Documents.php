<?php

declare(strict_types=1);

use App\Actors\ActorReference;
use App\Support\Data\RecordIdentity;
use Domain\Documents\Events\DocumentClosed;
use Domain\Documents\Events\DocumentCreated;
use Domain\Documents\Events\DocumentDraftSaved;
use Domain\Documents\Events\DocumentFirstRevisionSet;
use Domain\Documents\Events\DocumentOpened;
use Domain\Documents\Events\DocumentPublished;
use Domain\Documents\Events\DraftKept;
use Domain\Documents\Events\RecordSettled;
use Domain\Documents\Events\ReportFiled;
use Domain\Documents\Events\TextUploadChunkCounted;
use Domain\Documents\Events\TextUploadConsumed;
use Domain\Documents\Events\TextUploadSealed;
use Tests\Architecture\Support\EventRole;
use Tests\Support\TestIds;

/**
 * The events of Documents with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    DocumentClosed::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'DocumentClose::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new DocumentClosed('document', 1, 2, 'draft'),
    ],
    DocumentCreated::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Document::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new DocumentCreated('document', 1, ActorReference::forUser('user')),
    ],
    DocumentDraftSaved::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'DocumentDraft::saveText',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new DocumentDraftSaved('document', 2, 'draft'),
    ],
    DocumentOpened::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'DocumentDraft::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new DocumentOpened('document', 1, 'draft', ActorReference::fromStored('agent', 'agent'), 1),
    ],
    DocumentPublished::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Document::publish',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new DocumentPublished('document', 1, 2),
    ],
    DraftKept::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'RetainedDraft::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new DraftKept('draft', 'document', 'kept'),
    ],
    RecordSettled::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Settles::settle',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new RecordSettled(new RecordIdentity('documents.document', TestIds::of(1))),
    ],
    ReportFiled::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Report::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ReportFiled('report', 1, ActorReference::forUser('user')),
    ],
    DocumentFirstRevisionSet::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Document::startWith',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new DocumentFirstRevisionSet('document', 'revision'),
    ],
    TextUploadChunkCounted::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'TextUpload::countChunk',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new TextUploadChunkCounted('upload'),
    ],
    TextUploadSealed::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'TextUpload::seal',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new TextUploadSealed('upload'),
    ],
    TextUploadConsumed::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'TextUpload::consume',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new TextUploadConsumed('upload'),
    ],
];
