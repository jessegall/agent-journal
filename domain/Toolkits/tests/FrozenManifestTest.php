<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests;

use Domain\Toolkits\Data\ToolkitManifestData;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Models\ToolkitBuild;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * An existing build can still read the entries stored in its manifest.
 */
#[TestSubject(ToolkitManifestData::class)]
final class FrozenManifestTest extends EngineTestCase
{
    public function test_a_saved_build_reads_its_frozen_entry_definitions(): void
    {
        $saved = <<<'JSON'
            {
                "chosen": [],
                "entries": [
                    {
                        "reference": {"key": "composer-install", "version": 1},
                        "name": "Composer",
                        "origin": "shipped",
                        "definition": {"type": "step", "value": {
                            "requires": [],
                            "platforms": ["linux/amd64", "linux/arm64"],
                            "source": "lines",
                            "recipeDigest": "dca97eb500e54874d791bcb5878caf70a145b3a3cc848fabaa436fd6bd650565",
                            "inputs": {
                                "lines": "COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer",
                                "exports": {"composer": "composer"}
                            }
                        }}
                    },
                    {
                        "reference": {"key": "composer", "version": 2},
                        "name": "composer",
                        "origin": "shipped",
                        "definition": {"type": "tool", "value": {
                            "step": {"key": "composer-install", "version": 1},
                            "programs": {"composer": "composer"},
                            "arguments": ["--version"],
                            "group": "PHP"
                        }}
                    }
                ],
                "stepKeys": ["composer-install"],
                "digest": "aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa",
                "newestVersions": {"composer": 2, "composer-install": 1}
            }
            JSON;
        $build = new ToolkitBuild()->newFromBuilder(['manifest' => $saved]);
        $manifest = $build->manifest;
        [$step] = $manifest->entriesOf(EntryType::Step);
        [$tool] = $manifest->entriesOf(EntryType::Tool);

        $this->assertTrue($step->runsLines());
        $this->assertSame('dca97eb500e54874d791bcb5878caf70a145b3a3cc848fabaa436fd6bd650565', $step->recipeDigest());
        $this->assertSame('COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer', $step->stepLines());
        $this->assertSame(['composer-install@1'], array_keys($tool->linkedPins()));
    }
}
