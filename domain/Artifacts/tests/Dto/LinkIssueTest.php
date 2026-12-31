<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Dto;

use App\Engine\Options\Some;
use App\Engine\Recordings\RecordedValues;
use Domain\Artifacts\Commands\IssueArtifactLink\IssueArtifactLinkCommand;
use Domain\Artifacts\Dto\LinkIssue;
use Domain\Artifacts\Enums\LinkLifetime;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LinkIssue::class)]
final class LinkIssueTest extends EngineTestCase
{
    public function test_a_recording_of_the_command_holds_no_secret(): void
    {
        $issue = new LinkIssue(
            'release',
            'manifest',
            'digest',
            LinkLifetime::Week,
            0,
            'operation',
            secret: new Some('a-very-secret-word'),
        );

        $values = $this->app->make(RecordedValues::class)->of(new IssueArtifactLinkCommand('artifact', $issue));

        $this->assertTrue(RecordedValues::holdSecret($values));
        $this->assertStringNotContainsString('a-very-secret-word', json_encode($values, JSON_THROW_ON_ERROR));
    }
}
