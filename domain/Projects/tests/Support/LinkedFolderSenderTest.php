<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use Domain\Projects\Support\LinkedFolderSender;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LinkedFolderSender::class)]
final class LinkedFolderSenderTest extends EngineTestCase
{
    use SeedsLinks;

    public function test_the_machine_of_a_linked_folder_is_known_by_its_key(): void
    {
        $project = $this->linkedProject(null);
        $key = $this->linkOf($project)->key()->get();

        $this->signOut();

        $this->withToken($key)->get('/sender')->assertNoContent();
        $this->withToken("{$key}0")->get('/sender')->assertUnauthorized();
    }
}
