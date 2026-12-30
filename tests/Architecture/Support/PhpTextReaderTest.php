<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\PrettyPrinter\Standard;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Texts\PhpTextMover;
use Tools\Refactoring\PHP\Support\Texts\PhpTextReader;
use Tools\Refactoring\PHP\Support\Texts\ProjectText;

#[TestSubject(PhpTextReader::class)]
final class PhpTextReaderTest extends EngineTestCase
{
    public function test_moving_no_text_reads_no_files(): void
    {
        $tree = new CodebaseTree(['/file-that-must-not-be-read.php']);

        $this->assertSame([], new PhpTextMover($tree, [])->move([]));
    }

    public function test_a_header_constant_stays_in_code(): void
    {
        $path = base_path('tests/Fixtures/RefactorTools/TextKeys/HeaderValue.php');
        $tree = new CodebaseTree([$path]);
        $files = iterator_to_array($tree->files(), false);
        $texts = new PhpTextReader()->textsOf($files[0]->statements, $path);
        $moved = array_filter($texts, static fn (ProjectText $text): bool => $text->isMoved());

        $this->assertNotContains('Bearer token', array_column($moved, 'text'));
        $this->assertNotContains('~^[a-z][a-z0-9_]*$~D', array_column($moved, 'text'));
        $this->assertNotContains('engine.journal_name', array_column($moved, 'text'));
        $this->assertNotContains('redis', array_column($moved, 'text'));
        $this->assertNotContains('info/refs', array_column($moved, 'text'));
        $this->assertNotContains('api.github.com', array_column($moved, 'text'));
        $this->assertNotContains('Bearer example value', array_column($moved, 'text'));
        $this->assertNotContains('Build output now', array_column($moved, 'text'));
        $this->assertNotContains('JOURNAL_RUNS_COMMIT=abc123', array_column($moved, 'text'));
        $this->assertNotContains('Special program value', array_column($moved, 'text'));
        $this->assertNotContains('Internal request value', array_column($moved, 'text'));
        $this->assertNotContains('Shared visible label', array_column($moved, 'text'));
        $this->assertNotContains('Secret program value', array_column($moved, 'text'));
        $this->assertNotContains('Private program value', array_column($moved, 'text'));
        $this->assertNotContains('Value sent to server', array_column($moved, 'text'));
        $this->assertContains('Choose a different option.', array_column($moved, 'text'));
        $this->assertNotContains('example.code', array_column($moved, 'text'));
        $this->assertNotContains('SendMessage', array_column($moved, 'text'));
        $this->assertNotContains('Bash', array_column($moved, 'text'));
        $this->assertNotContains('Human', array_column($moved, 'text'));

        $unknown = array_filter($texts, static fn (ProjectText $text): bool => $text->text === 'Human');

        $this->assertCount(1, $unknown);
        $this->assertSame('code destination cannot be followed', array_values($unknown)[0]->reason->get());
        $this->assertNotContains('Internal option name', array_column($moved, 'text'));
    }

    public function test_a_returned_label_does_not_prove_a_constant_is_displayed(): void
    {
        $path = base_path('tests/Fixtures/RefactorTools/TextKeys/NoteTexts.php');
        $tree = new CodebaseTree([$path]);
        $files = iterator_to_array($tree->files(), false);
        $texts = new PhpTextReader()->textsOf($files[0]->statements, $path);
        $moved = array_filter($texts, static fn (ProjectText $text): bool => $text->isMoved());

        $this->assertNotContains('Nothing here yet.', array_column($moved, 'text'));
        $this->assertSame(['notes.texts.title'], array_values(array_column($moved, 'key')));
        $this->assertCount(4, array_filter($texts, static fn (ProjectText $text): bool => ! $text->isMoved()));
    }

    public function test_a_constant_with_an_unfollowed_use_stays_in_the_written_code(): void
    {
        $path = base_path('tests/Fixtures/RefactorTools/TextKeys/NotePage.php');
        $tree = new CodebaseTree([$path]);
        $files = iterator_to_array($tree->files(), false);
        $texts = new PhpTextReader()->textsOf($files[0]->statements, $path);

        new PhpTextMover($tree, [$path => $files[0]])->move($texts);

        $written = $files[0]->printed(new Standard());

        $this->assertStringContainsString('DELETE_QUESTION', $written);
        $this->assertStringContainsString('get => __(', $written);
    }
}
