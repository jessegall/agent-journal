<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support\GithubApi;

use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Support\GithubApi\GraphqlResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GraphqlResponse::class)]
final class GraphqlResponseTest extends EngineTestCase
{
    public function test_what_the_journal_added_is_removed_and_the_rest_stays_as_it_is(): void
    {
        $response = '{"data":{"nodes":[{"journalRepository":{"nameWithOwner":"Acme/Site"},"title":"é","fields":{},"labels":[]}]}}';

        $this->assertSame(
            '{"data":{"nodes":[{"title":"é","fields":{},"labels":[]}]}}',
            GraphqlResponse::checked($response, ['acme/site']),
        );
    }

    public function test_a_repository_that_was_renamed_holds_its_issues_by_the_new_name(): void
    {
        $response = '{"data":{"repository":{"journalName":"acme/new","issue":{"journalRepository":{"nameWithOwner":"acme/new"}}}}}';

        $this->assertSame('{"data":{"repository":{"issue":{}}}}', GraphqlResponse::checked($response, ['acme/old']));
    }

    public function test_the_count_of_a_search_goes_only_with_its_results(): void
    {
        $this->assertSame('{"search":{"nodes":[]}}', GraphqlResponse::checked(
            '{"search":{"journalFound":"SearchResultItemConnection","total":12,"nodes":[]}}',
            ['acme/site'],
        ));

        $this->assertSame('{"search":{"edges":[{"cursor":"a"}]}}', GraphqlResponse::checked(
            '{"search":{"journalFound":"x","nodes":12,"edges":[{"cursor":"a"}]}}',
            ['acme/site'],
        ));

        $this->assertSame('{"search":{"issueCount":1,"nodes":[{"title":"x"}]}}', GraphqlResponse::checked(
            '{"search":{"journalFound":"x","issueCount":1,"nodes":[{"journalRepository":{"nameWithOwner":"acme/site"},"title":"x"}]}}',
            ['acme/site'],
        ));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function foreignResponses(): array
    {
        return [
            'an issue of another repository' => [
                '{"data":{"node":{"journalRepository":{"nameWithOwner":"acme/other"}}}}',
            ],
            'an issue that does not say where it stands' => ['{"data":{"node":{"journalRepository":null}}}'],
            'a response that cannot be read' => ['<html>'],
        ];
    }

    #[DataProvider('foreignResponses')]
    public function test_a_response_with_anything_of_another_repository_is_refused(string $response): void
    {
        $this->expectException(IntegrationAccountRefused::class);

        GraphqlResponse::checked($response, ['acme/site']);
    }
}
