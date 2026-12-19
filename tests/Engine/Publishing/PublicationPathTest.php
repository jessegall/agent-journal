<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Publishing\Dto\PublicationPath;
use App\Engine\Publishing\Enums\PublicationRoot;
use App\Engine\Publishing\Exceptions\PublicationRefused;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;

#[EngineTest(PublicationPath::class)]
final class PublicationPathTest extends EngineTestCase
{
    public function test_the_login_file_of_every_program_is_refused_in_a_path(): void
    {
        foreach ($this->app->make(AccountProviderRegistry::class)->all() as $provider) {
            $refused = false;

            try {
                PublicationPath::of(PublicationRoot::ProgramHome, 'folder/'.$provider->loginFile());
            } catch (PublicationRefused) {
                $refused = true;
            }

            $this->assertTrue($refused, $provider->key());
        }
    }

    public function test_an_ordinary_file_below_the_root_is_kept(): void
    {
        $path = PublicationPath::of(PublicationRoot::ProgramHome, 'skills/notes/SKILL.md');

        $this->assertSame('skills/notes/SKILL.md', $path->relative);
    }
}
