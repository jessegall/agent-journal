<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Pages;

use Domain\Plugins\Http\Pages\PluginReviewPage;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Resources\PluginReleaseResource;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;

#[TestSubject(PluginReviewPage::class)]
final class PluginReviewPageTest extends PluginPageTestCase
{
    public function test_it_shows_what_the_release_brings_and_what_an_approval_is_sent_with(): void
    {
        $staged = $this->stagedImport('1.0.0', ['project.read', 'skills.publish'], self::CHECKS);

        $this->get(self::addressOf($staged))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('plugins/Review')
            ->where('review.version', '1.0.0')
            ->where('review.state.label', __('plugins.states.not_approved'))
            ->where('review.contents.rights.0.label', __('plugins.rights.read'))
            ->where('review.contents.checks.0.id', 'php')
            ->where('review.contents.checks.0.paths', ['app/**'])
            ->where('review.contents.skills', ['imported'])
            ->where('review.settings.0.lines', ['low'])
            ->where('review.approval.digest', $staged->digest)
            ->etc());
    }

    public function test_a_release_that_checks_in_an_image_of_its_own_shows_that_image_before_it_is_approved(): void
    {
        $image = 'ghcr.io/someone/checker@sha256:'.str_repeat('a1', 32);

        $staged = $this->stagedImport('1.0.0', ['project.read', 'checks.run', 'checks.run-image'], [
            'checker' => [
                'image' => $image,
                'command' => ['check', '{project}'],
            ],
        ]);

        $this->get(self::addressOf($staged))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('review.contents.rights.2.label', __('plugins.rights.own_image'))
            ->where('review.contents.rights.2.line', $image)
            ->etc());
    }

    public function test_a_release_with_a_tool_shows_what_agents_can_do_with_it(): void
    {
        $staged = $this->stagedImport('1.0.0', ['project.read', 'tools.run'], [
            'manifestVersion' => 2,
            'tools' => [[
                'id' => 'count',
                'title' => 'Count words',
                'description' => 'Counts the words of a text.',
                'input' => ['type' => 'object', 'properties' => ['text' => ['type' => 'string']]],
                'runs' => 'now',
                'command' => ['wc', '{input}'],
            ]],
        ]);

        $this->get(self::addressOf($staged))->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('review.contents.tools', 1)
            ->where('review.contents.tools.0.title', 'Count words')
            ->where('review.contents.tools.0.description', 'Counts the words of a text.')
            ->etc());
    }

    public function test_a_release_from_a_repository_shows_its_branch_and_the_exact_commit(): void
    {
        $commit = str_repeat('a1', 20);
        $staged = $this->stagedImport('1.0.0');

        self::takenFromRepository($staged, $commit);

        $this->get(self::addressOf($staged))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('review.origin.1', [
                'label' => __('plugins.facts.revision'),
                'lines' => ['main'],
            ])
            ->where('review.origin.2', [
                'label' => __('plugins.facts.commit'),
                'lines' => [$commit],
            ])
            ->etc());
    }

    public function test_an_approved_release_can_not_be_approved_again(): void
    {
        $approved = $this->approvedImport($this->owner, '1.0.0', ['project.read']);

        $this->get(self::addressOf($approved))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('review.approval', null)
            ->etc());
    }

    public function test_a_guessed_release_and_a_viewer_who_does_not_own_the_journal_find_nothing(): void
    {
        $staged = $this->stagedImport('1.0.0');

        $this->get("/plugins/{$staged->pluginId}/releases/01jguessedaaaaaaaaaaaaaaaa")->assertNotFound();
        $this->get("/plugins/01jguessedaaaaaaaaaaaaaaaa/releases/{$staged->id}")->assertNotFound();

        $this->assertHiddenFromOthers([self::addressOf($staged)]);
    }

    /**
     * The address of the review of the release.
     */
    private static function addressOf(PluginReleaseResource $release): string
    {
        return route('plugins.releases.show', [$release->pluginId, $release->id]);
    }

    /**
     * Makes the stored release one of the main branch of a repository at the commit.
     *
     * @param  PluginReleaseResource  $staged
     * @param  string  $commit
     * @return void
     */
    #[WritesRecords('a release of a repository, which only a container with a network can stage')]
    private static function takenFromRepository(PluginReleaseResource $staged, string $commit): void
    {
        Plugin::query()->findOrFail($staged->pluginId)->releases()->findOrFail($staged->id)
            ->forceFill([
                'source_type' => 'git',
                'source_revision' => 'main',
                'commit' => $commit,
            ])->saveQuietly();
    }
}
