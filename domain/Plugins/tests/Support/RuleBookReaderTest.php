<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use Domain\Plugins\Dto\RuleBook;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Support\PluginReleaseDisk;
use Domain\Plugins\Support\RuleBookReader;
use Illuminate\Filesystem\Filesystem;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RuleBookReader::class)]
final class RuleBookReaderTest extends EngineTestCase
{
    use SeedsImportedReleases;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->useImportFolders();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->forgetImportedReleases();

        parent::tearDown();
    }

    public function test_the_names_and_the_repair_of_a_rule_come_from_the_exact_copy_of_the_release(): void
    {
        $rule = $this->bookOf([
            'skills' => ['example-flow' => 'Flow'],
            'rules' => ['late-return' => [
                'name' => 'Return that comes late',
                'meaning' => 'It returns late.',
                'repair' => 'Return early.',
                'skill' => 'example-flow',
                'wrong' => 'late()',
                'right' => 'early()',
            ]],
        ])->ruleOf('late-return');

        $this->assertSame('Return that comes late', $rule->name);
        $this->assertSame('It returns late.', $rule->meaning->get());
        $this->assertSame('Return early.', $rule->repair->get());
        $this->assertSame('Flow', $rule->skill->get()->title);
        $this->assertSame('example-flow', $rule->skill->get()->key);
        $this->assertSame('late()', $rule->wrong->get());
        $this->assertSame('early()', $rule->right->get());
    }

    public function test_a_rule_the_plugin_does_not_describe_or_describes_in_another_shape_goes_by_its_id(): void
    {
        $book = $this->bookOf([
            'skills' => 'none',
            'rules' => [
                'late-return' => [
                    'name' => ['a'],
                    'meaning' => 3,
                    'skill' => 'example-flow',
                ],
                'other' => 'text',
            ],
        ]);

        $this->assertSame('Late return', $book->nameOf('late-return'));
        $this->assertTrue($book->ruleOf('late-return')->meaning->isEmpty());
        $this->assertSame('example-flow', $book->ruleOf('late-return')->skill->get()->title);
        $this->assertSame('Other', $book->nameOf('other'));
        $this->assertSame('Unknown one', $book->nameOf('unknown-one'));
        $this->assertSame('Unknown one', RuleBook::fromJson('{')->nameOf('unknown-one'));
    }

    public function test_a_package_describes_each_of_its_rules(): void
    {
        $disk = new Filesystem();
        $folder = base_path('domain/Plugins/tests/Fixtures/imports/line-counter');
        $text = (string) $disk->get("{$folder}/rules/rules.json");
        $book = RuleBook::fromJson($text);
        $codes = array_keys(json_decode($text, true)['rules']);

        $this->assertContains('line-width', $codes);

        foreach ($codes as $code) {
            $rule = $book->ruleOf((string) $code);

            $this->assertTrue($rule->meaning->isDefined(), "{$code} has no meaning");
            $this->assertTrue($rule->repair->isDefined(), "{$code} has no repair");
            $this->assertNotSame($rule->skill->get()->key, $rule->skill->get()->title);
        }
    }

    /**
     * The book of a release whose package holds these rules.
     *
     * @param  array<string, mixed>  $rules
     * @return RuleBook
     */
    private function bookOf(array $rules): RuleBook
    {
        $release = new PluginRelease();

        $release->digest = 'sha256:kept';

        $release->manifest = [
            'files' => ['rules/rules.json'],
            'checker' => [
                'key' => 'example',
                'files' => ['**'],
                'rules' => 'rules/rules.json',
            ],
        ];

        $folder = $this->app->make(PluginReleaseDisk::class)->folderOf($release->digest);
        $disk = new Filesystem();

        $disk->ensureDirectoryExists("{$folder}/rules");

        $disk->put("{$folder}/rules/rules.json", (string) json_encode($rules));

        return $this->app->make(RuleBookReader::class)->bookOf($release);
    }
}
