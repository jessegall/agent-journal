<?php

declare(strict_types=1);

namespace Tests\Engine\Git;

use App\Engine\Git\Dto\RepositoryLink;
use App\Engine\Git\Enums\RevisionType;
use App\Engine\Git\Exceptions\RepositoryLinkRefused;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RepositoryLink::class)]
final class RepositoryLinkTest extends EngineTestCase
{
    #[TestWith(['https://github.com/acme/box-labels'])]
    #[TestWith(['github.com/acme/box-labels'])]
    #[TestWith(['acme/box-labels'])]
    #[TestWith(['git@github.com:acme/box-labels.git'])]
    #[TestWith(['ssh://git@github.com/acme/box-labels.git'])]
    public function test_each_way_to_link_a_repository_reads_it(string $text): void
    {
        $link = RepositoryLink::read($text)->get();

        $this->assertSame('https://github.com/acme/box-labels', $link->address->webAddress());
        $this->assertTrue($link->revision->isEmpty());
    }

    #[TestWith(['https://github.com/acme/box-labels/tree/next', RevisionType::Branch, 'next'])]
    #[TestWith(['https://github.com/acme/box-labels/tree/feature/labels/', RevisionType::Branch, 'feature/labels'])]
    #[TestWith(['acme/box-labels/releases/tag/v1.2', RevisionType::Tag, 'v1.2'])]
    #[TestWith([
        'https://github.com/acme/box-labels/commit/9F2C000000000000000000000000000000000000',
        RevisionType::Commit,
        '9f2c000000000000000000000000000000000000',
    ])]
    public function test_a_link_gives_the_branch_tag_or_commit_it_points_at(
        string $text,
        RevisionType $type,
        string $name,
    ): void {
        $link = RepositoryLink::read($text)->get();
        $revision = $link->revision->get();

        $this->assertSame('acme/box-labels', $link->address->fullName());
        $this->assertSame([$type, $name], [$revision->type, $revision->name]);
    }

    public function test_a_link_to_another_server_reads_it(): void
    {
        $link = RepositoryLink::read('https://git.example.com/group/box-labels/-/tree/next')->get();

        $this->assertSame('git.example.com/group/box-labels', $link->address->displayName());
        $this->assertSame('next', $link->revision->get()->name);
    }

    #[TestWith(['https://me:key@git.example.com/a/b'])]
    #[TestWith(['https://KEY@git.example.com/a/b'])]
    #[TestWith(['https://git@git.example.com/a/b'])]
    #[TestWith(['ssh://KEY@git.example.com/a/b'])]
    #[TestWith(['me:key@git.example.com/a/b'])]
    #[TestWith(['KEY@git.example.com/a/b'])]
    public function test_a_link_with_a_login_is_refused(string $text): void
    {
        $this->expectExceptionObject(RepositoryLinkRefused::keyInLink());

        RepositoryLink::read($text);
    }

    #[TestWith(['https://github.com/acme'])]
    #[TestWith(['http://github.com/acme/box-labels'])]
    #[TestWith(['https://github.com/acme/box-labels/tree/-upload-pack=x'])]
    #[TestWith(['https://github.com/acme/box-labels/tree/a..b'])]
    #[TestWith(['https://github.com/acme/box-labels/tree/a:b'])]
    #[TestWith(['https://github.com/acme/box-labels/commit/9f2c'])]
    public function test_a_text_that_is_no_link_to_a_repository_is_none(string $text): void
    {
        $this->assertTrue(RepositoryLink::read($text)->isEmpty(), $text);
    }
}
