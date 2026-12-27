<?php

declare(strict_types=1);

namespace Domain\Delegation\Tests\Dto;

use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Dto\DispatchRequest;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DispatchRequest::class)]
final class DispatchRequestTest extends EngineTestCase
{
    public function test_other_projects_and_commits_split_an_implicit_machine_request(): void
    {
        $origin = new RunOrigin('test-run', 'test-actor', 'inbox:test-inbox');
        $project = str_repeat('1', 26);
        $commit = str_repeat('a', 40);
        $base = DispatchAgentData::new('Reader', 'Review the fixtures.', machine: 'Laptop 2', commit: $commit, project: $project);
        $otherProject = DispatchAgentData::new('Reader', 'Review the fixtures.', machine: 'Laptop 2', commit: $commit, project: str_repeat('2', 26));
        $otherCommit = DispatchAgentData::new('Reader', 'Review the fixtures.', machine: 'Laptop 2', commit: str_repeat('b', 40), project: $project);

        $digest = DispatchRequest::of($origin, 'profile', $base)->requestDigest;

        $this->assertNotSame($digest, DispatchRequest::of($origin, 'profile', $otherProject)->requestDigest);
        $this->assertNotSame($digest, DispatchRequest::of($origin, 'profile', $otherCommit)->requestDigest);
        $this->assertSame($digest, DispatchRequest::of($origin, 'profile', $base)->requestDigest);
    }
}
