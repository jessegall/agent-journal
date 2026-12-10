<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Unit\Events;

use App\Actors\ActorReference;
use App\Http\Enums\PageData;
use Domain\Documents\Events\DocumentCreated;
use Domain\Documents\Events\ReportFiled;
use Domain\Documents\Tests\TestCase;
use Tests\Deprecated\Support\Assertions\AssertsListSubjects;

/**
 * A filed report refreshes the reports list and a created document the documents list, each no other.
 */
final class DocumentsListSubjectsTest extends TestCase
{
    use AssertsListSubjects;

    public function test_a_filed_report_refreshes_the_reports_list(): void
    {
        $fact = new ReportFiled('report', 1, ActorReference::forAgent('agent'));

        $this->assertChangesOnlyLists($fact, PageData::Reports);
    }

    public function test_a_created_document_refreshes_the_documents_list(): void
    {
        $fact = new DocumentCreated('document', 1, ActorReference::forAgent('agent'));

        $this->assertChangesOnlyLists($fact, PageData::Documents);
    }
}
