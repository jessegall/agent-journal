<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support\GithubApi;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Integrations\Support\GithubApi\GraphqlDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GraphqlDocument::class)]
final class GraphqlDocumentTest extends EngineTestCase
{
    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function documents(): array
    {
        return [
            'a query with a fragment' => ['query A($f: X = {a: "}"}) { b(f: $f) { ...c } } fragment c on D { e }', []],
            'a query without a word' => ['{ viewer { login } }', []],
            'a change' => ["mutation A(\$input: B!) {\n  createIssue(input: \$input) { issue { id } }\n}", ['createIssue']],
            'a change under another name' => ['mutation { addComment: deleteIssue(input: {}) { x } }', ['deleteIssue']],
            'a second change after a text that looks like the end' => [
                'mutation { addComment(input: {body: "} mutation {"}) @include(if: true) { x } deleteIssue }',
                ['addComment', 'deleteIssue'],
            ],
            'a change with a long text' => [
                'mutation { addComment(input: {body: "'.str_repeat('long \\n', 8_000).'"}) { x } }',
                ['addComment'],
            ],
            'a change in a second part' => ["# mutation\nquery { a }\nmutation X { mergePullRequest { y } }", ['mergePullRequest']],
        ];
    }

    /**
     * @param  string  $text
     * @param  list<string>  $names
     */
    #[DataProvider('documents')]
    public function test_it_names_every_change_of_a_request(string $text, array $names): void
    {
        $this->assertEquals(new Some($names), GraphqlDocument::mutationsIn($text));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unreadableDocuments(): array
    {
        return [
            'nothing' => [''],
            'a text over several lines' => ['mutation { addComment(body: """a""") { x } }'],
            'a change behind a text with more quotes at its end' => [
                'query a { b(c: ["""x"""""" "]) { d } } mutation e { deleteRef { f } } #"""]) { d } }',
            ],
            'a fragment among the changes' => ['mutation { ...a } fragment a on Mutation { deleteRepository { x } }'],
            'a change that never ends' => ['mutation { addComment(input: {}) { x }'],
            'a mark it does not know' => ['mutation { addComment } %'],
            'a word it does not know' => ['extend { deleteIssue }'],
        ];
    }

    #[DataProvider('unreadableDocuments')]
    public function test_a_request_it_cannot_read_whole_has_no_list(string $text): void
    {
        $this->assertEquals(new None(), GraphqlDocument::mutationsIn($text));
    }
}
