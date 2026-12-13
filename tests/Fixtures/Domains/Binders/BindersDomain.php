<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Binders;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Records\Contracts\ShareRecordContributor;
use App\Deprecated\Records\Dtos\ShareRecordDefinition;
use App\Deprecated\Domains\Domain;

final class BindersDomain extends Domain implements ShareRecordContributor
{
    public function description(): string
    {
        return 'A fixture domain whose binders link to sheets, cards and tabs, three shareable types, and to memos, which are not linkable for sharing.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    public function shareRecords(): array
    {
        return [
            new ShareRecordDefinition('binders.binder', Binder::class, BinderShareProvider::class, []),
            new ShareRecordDefinition(
                'binders.sheet',
                BinderPage::class,
                BinderShareProvider::class,
                ['share-linked-record'],
            ),
            new ShareRecordDefinition(
                'binders.card',
                BinderPage::class,
                BinderShareProvider::class,
                ['share-linked-record'],
            ),
            new ShareRecordDefinition(
                'binders.tab',
                BinderPage::class,
                BinderShareProvider::class,
                ['share-linked-record'],
            ),
            new ShareRecordDefinition('binders.memo', BinderPage::class, BinderShareProvider::class, []),
        ];
    }
}
