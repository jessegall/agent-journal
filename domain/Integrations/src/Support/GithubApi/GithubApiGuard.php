<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Http\Requests\RelayGithubApiRequest;

/**
 * Decides what an agent may do on GitHub with the account of its chat: read all but keys and secrets, and work on issues,
 * pull requests, releases and workflows. It names what may be written, so anything GitHub adds is refused at first.
 */
final readonly class GithubApiGuard
{
    /**
     * What may be made and changed in a repository.
     */
    private const array WRITABLE_PATHS = [
        'issues(/.+)?',
        'labels(/.+)?',
        'milestones(/\d+)?',
        'pulls(/\d+)?',
        'pulls/\d+/(comments|reviews)(/.+)?',
        'pulls/\d+/(requested_reviewers|merge|update-branch)',
        'pulls/comments/\d+(/reactions)?',
        'comments/\d+/reactions',
        'commits/[^/]+/comments',
        'merges',
        'merge-upstream',
        'releases(/.+)?',
        'git/(refs|tags)(/.+)?',
        'actions/workflows/[^/]+/dispatches',
        'actions/runs/\d+/(rerun|rerun-failed-jobs|cancel)',
        'actions/jobs/\d+/rerun',
    ];

    /**
     * What may be taken away in a repository: marks on an issue or a pull request, a file of a release, and a branch.
     */
    private const array REMOVABLE_PATHS = [
        'issues/\d+/labels(/.+)?',
        'issues/\d+/(assignees|lock|reactions|sub_issue)(/[^/]+)?',
        '(issues|pulls)/comments/\d+/reactions/\d+',
        'pulls/\d+/requested_reviewers',
        'releases/assets/\d+',
        'git/refs/heads(/|%2F).+',
    ];

    /**
     * What nobody reads through the journal: keys, secrets, and the addresses GitHub calls or writes to.
     */
    private const string HIDDEN_PATHS = '#^(repos/[^/]+/[^/]+|repositories/\d+|orgs/[^/]+|organizations/\d+|user)/'
        .'((actions|codespaces|dependabot)/(organization-)?secrets|environments/.+/secrets|keys|hooks|gpg_keys|ssh_signing_keys|emails)(/|$)#i';

    /**
     * The changes a GraphQL request may make.
     */
    private const array MUTATIONS = [
        'addAssigneesToAssignable',
        'addComment',
        'addLabelsToLabelable',
        'addPullRequestReview',
        'addPullRequestReviewComment',
        'addPullRequestReviewThread',
        'addPullRequestReviewThreadReply',
        'addReaction',
        'closeIssue',
        'closePullRequest',
        'convertPullRequestToDraft',
        'createIssue',
        'createLabel',
        'createLinkedBranch',
        'createPullRequest',
        'disablePullRequestAutoMerge',
        'enablePullRequestAutoMerge',
        'markPullRequestReadyForReview',
        'mergePullRequest',
        'removeAssigneesFromAssignable',
        'removeLabelsFromLabelable',
        'removeReaction',
        'reopenIssue',
        'reopenPullRequest',
        'replaceActorsForAssignable',
        'requestReviews',
        'requestReviewsByLogin',
        'resolveReviewThread',
        'submitPullRequestReview',
        'unresolveReviewThread',
        'updateIssue',
        'updateIssueComment',
        'updateLabel',
        'updatePullRequest',
        'updatePullRequestBranch',
        'updatePullRequestReview',
    ];

    /**
     * Why the request is not passed on, as the agent reads it; none for one that may go.
     *
     * @param  RelayGithubApiRequest  $request
     * @return Option<string>
     */
    public function refusalOf(RelayGithubApiRequest $request): Option
    {
        if ($request->isGraphql()) {
            return self::refusalOfGraphql($request);
        }

        if ($request->githubPath()->filter(self::isAllowed($request, ?))->isDefined()) {
            return new None();
        }

        return new Some(__('integrations.prompts.github_api.refused', [
            'method' => $request->method(),
            'path' => $request->shownPath(),
        ]));
    }

    /**
     * Whether the request may go to the path, by each way a server can read it.
     */
    private static function isAllowed(RelayGithubApiRequest $request, GithubPath $path): bool
    {
        return self::isAllowedAt($request, $path->written()) && self::isAllowedAt($request, $path->decoded());
    }

    /**
     * Whether the request may go to the path as it reads here.
     */
    private static function isAllowedAt(RelayGithubApiRequest $request, string $path): bool
    {
        if ($request->isUpload()) {
            return $request->isMethod('POST') && self::isIn(['releases/\d+/assets'], $path);
        }

        if ($request->isReading()) {
            return ! preg_match(self::HIDDEN_PATHS, $path);
        }

        if ($request->isMethod('DELETE')) {
            return self::isIn(self::REMOVABLE_PATHS, $path);
        }

        return self::isIn(self::WRITABLE_PATHS, $path);
    }

    /**
     * Whether the path is one of these in a repository.
     *
     * @param  list<string>  $patterns
     * @param  string  $path
     * @return bool
     */
    private static function isIn(array $patterns, string $path): bool
    {
        return preg_match('#^repos/[^/]+/[^/]+/('.implode('|', $patterns).')$#D', $path) === 1;
    }

    /**
     * Why the GraphQL request is not passed on; none for one that only reads or makes changes that are allowed.
     *
     * @param  RelayGithubApiRequest  $request
     * @return Option<string>
     */
    private static function refusalOfGraphql(RelayGithubApiRequest $request): Option
    {
        $mutations = $request->graphqlText()->flatMap(GraphqlDocument::mutationsIn(...));

        foreach ($mutations as $names) {
            $refused = array_diff($names, self::MUTATIONS);

            return Option::when($refused !== [], static fn (): string => __('integrations.prompts.github_api.mutation_refused', [
                'names' => implode(', ', $refused),
            ]));
        }

        return new Some(__('integrations.prompts.github_api.unreadable'));
    }
}
