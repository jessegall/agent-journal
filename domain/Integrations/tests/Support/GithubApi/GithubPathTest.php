<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support\GithubApi;

use App\Engine\Options\None;
use Domain\Integrations\Support\GithubApi\GithubPath;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GithubPath::class)]
final class GithubPathTest extends EngineTestCase
{
    /**
     * @param  string  $written
     * @param  list<string>  $names
     */
    #[TestWith(['', []])]
    #[TestWith(['repos/acme/site', ['repos', 'acme', 'site']])]
    #[TestWith(['repos/acme/site%2Freleases%2F1', ['repos', 'acme', 'site/releases/1']])]
    #[TestWith(['labels/good%20first%252Fissue', ['labels', 'good first%2Fissue']])]
    public function test_a_written_slash_stays_in_its_name_and_goes_out_as_it_came(string $written, array $names): void
    {
        $path = GithubPath::read($written)->get();

        $this->assertSame($names, $path->names);
        $this->assertSame($written, $path->written());
    }

    #[TestWith(['issues/../keys'])]
    #[TestWith(['issues/%2e%2E/keys'])]
    #[TestWith(['labels/x%2F..%2F..%2Fkeys'])]
    #[TestWith(['issues//7'])]
    #[TestWith(['issues/'])]
    #[TestWith(['labels/%2F'])]
    #[TestWith(['issues/7%0a'])]
    #[TestWith(['issues%5c7'])]
    public function test_a_path_a_server_can_read_as_another_is_none(string $written): void
    {
        $this->assertEquals(new None(), GithubPath::read($written));
    }
}
