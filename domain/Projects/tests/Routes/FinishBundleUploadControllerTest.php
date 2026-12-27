<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use Domain\Projects\Http\Controllers\FinishBundleUploadController;
use Domain\Projects\Jobs\CheckProjectBundle;
use Domain\Projects\Tests\Support\SeedsBundles;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FinishBundleUploadController::class)]
final class FinishBundleUploadControllerTest extends EngineTestCase
{
    use SeedsBundles;

    public function test_only_the_source_can_have_the_uploaded_branch_checked_and_retry_its_receipt(): void
    {
        $bundle = $this->branchBundle();
        $path = $this->bundleAddress($bundle).'/finish';

        $this->receiveBundle($bundle, 'branch bytes', false);

        Queue::fake([CheckProjectBundle::class]);

        $this->withExceptionHandling();

        $this->withToken(self::READER_KEY)->postJson($path)->assertNotFound();
        $this->withToken(self::SOURCE_KEY)->postJson($path)->assertAccepted();

        $this->postJson($path)->assertAccepted();

        Queue::assertPushed(CheckProjectBundle::class, 1);
    }
}
