<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use Domain\Projects\Http\Controllers\ReadBundlePartController;
use Domain\Projects\Tests\Support\SeedsBundles;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadBundlePartController::class)]
final class ReadBundlePartControllerTest extends EngineTestCase
{
    use SeedsBundles;

    public function test_only_the_reader_can_get_a_prepared_bundle_part_with_its_checksum(): void
    {
        $bundle = $this->branchBundle();
        $path = $this->bundleAddress($bundle).'/parts/0';
        $bytes = 'a checked bundle part';
        $manifest = $this->receiveBundle($bundle, $bytes);

        $this->withExceptionHandling();

        $this->withToken(self::SOURCE_KEY)->get($path)->assertNotFound();

        $this->withToken(self::READER_KEY)->get($path)
            ->assertOk()->assertHeader('X-Journal-Sha256', $manifest->digest)->assertContent($bytes);

        $this->get($this->bundleAddress($bundle).'/parts/1')->assertNotFound();
    }
}
