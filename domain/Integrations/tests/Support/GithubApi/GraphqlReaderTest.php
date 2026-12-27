<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support\GithubApi;

use Domain\Integrations\Dto\GraphqlSelection;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Support\GithubApi\GraphqlReader;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GraphqlReader::class)]
final class GraphqlReaderTest extends EngineTestCase
{
    /**
     * @return array<string, array{string, array<string, mixed>, string}>
     */
    public static function requests(): array
    {
        return [
            'a query without a word' => ['{ viewer { login } }', [], 'viewer{login}'],
            'a value of a variable' => [
                'query A($owner: String!, $name: [ID!]! = ["x"]) { repository(owner: $owner, name: $name) { id } }',
                ['owner' => 'acme'],
                'repository{"owner":"acme","name":["x"]}{id}',
            ],
            'a value given in the place of the own one' => [
                'query ($name: String = "site") { repository(name: $name) { id } }',
                ['name' => null],
                'repository{"name":null}{id}',
            ],
            'an argument whose variable has no value' => [
                'query ($after: String) { issues(first: 5, after: $after, by: {field: NAME, to: $after}) { id } }',
                [],
                'issues{"first":5,"by":{"field":"NAME"}}{id}',
            ],
            'a field by its own name' => ['{ mine: repository { id } }', [], 'repository{id}'],
            'a text with written marks' => ['{ a(b: "\u0061\"") { id } }', [], 'a{"b":"a\""}{id}'],
            'a fragment before and after its use' => [
                'fragment A on Issue { id ...B } query { node { ...A } } fragment B on Node { number }',
                [],
                'node{on Issue{id,on Node{number}}}',
            ],
            'a fragment written in its place' => [
                '{ node { ... on Issue @include(if: true) { id } ... { url } } }',
                [],
                'node{on Issue{id},on {url}}',
            ],
        ];
    }

    /**
     * @param  string  $text
     * @param  array<string, mixed>  $variables
     * @param  string  $expected
     */
    #[DataProvider('requests')]
    public function test_it_fills_in_variables_and_fragments(string $text, array $variables, string $expected): void
    {
        $operation = GraphqlReader::read($text, $variables);

        $this->assertFalse($operation->isChange);
        $this->assertSame($expected, self::written($operation->selections));
    }

    public function test_it_says_when_the_request_changes_something(): void
    {
        $operation = GraphqlReader::read('mutation A($i: X!) { addComment(input: $i) { id } }', [
            'i' => ['body' => 'b'],
        ]);

        $this->assertTrue($operation->isChange);
        $this->assertSame('addComment{"input":{"body":"b"}}{id}', self::written($operation->selections));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unreadableRequests(): array
    {
        return [
            'nothing' => [''],
            'two queries' => ['query A { a } query B { b }'],
            'only a fragment' => ['fragment A on B { c }'],
            'one that stays open' => ['subscription { a }'],
            'a fragment that is not there' => ['{ ...A }'],
            'a fragment that holds itself' => ['{ ...A } fragment A on B { ...A }'],
            'two fragments with one name' => ['{ ...A } fragment A on B { c } fragment A on B { d }'],
            'fragments that grow without end' => ['{ ...A } '.self::growingFragments()],
            'a variable nobody declared' => ['{ a(b: [$c]) { d } }'],
            'an argument given twice' => ['{ a(b: 1, b: 2) { c } }'],
            'a directive it does not know' => ['{ a @other(if: true) { c } }'],
            'a group that never closes' => ['{ a { b }'],
            'a group that closes with another mark' => ['{ a(b: [1)] { c } }'],
            'a group that asks nothing' => ['{ a { } }'],
            'a text over several lines' => ['{ a(b: """c""") { d } }'],
            'words after the end' => ['{ a } b'],
        ];
    }

    #[DataProvider('unreadableRequests')]
    public function test_a_request_it_cannot_read_whole_is_refused(string $text): void
    {
        $this->expectException(IntegrationAccountRefused::class);

        GraphqlReader::read($text, []);
    }

    /**
     * Fragments that each hold the next one ten times.
     */
    private static function growingFragments(): string
    {
        $names = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
        $texts = [];

        foreach ($names as $index => $name) {
            $inner = str_repeat('...'.($names[$index + 1] ?? 'Z').' ', 10);

            $texts[] = "fragment {$name} on T { {$inner} }";
        }

        return implode(' ', $texts).' fragment Z on T { a }';
    }

    /**
     * The selections as one short line.
     *
     * @param  list<GraphqlSelection>  $selections
     * @return string
     */
    private static function written(array $selections): string
    {
        return implode(',', array_map(static function (GraphqlSelection $selection): string {
            $name = $selection->isFragment() ? 'on '.$selection->onType->getOrElse('') : $selection->name;
            $arguments = $selection->arguments !== [] ? json_encode($selection->arguments) : '';
            $inner = $selection->selections !== [] ? '{'.self::written($selection->selections).'}' : '';

            return $name.$arguments.$inner;
        }, $selections));
    }
}
