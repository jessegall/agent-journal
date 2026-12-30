<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Texts\FrontendTextReader;
use Tools\Refactoring\PHP\Support\Texts\ProjectText;

#[TestSubject(FrontendTextReader::class)]
final class FrontendTextReaderTest extends EngineTestCase
{
    public function test_program_values_are_not_moved(): void
    {
        $path = base_path('tests/Fixtures/RefactorTools/TextKeys/ProgramValues.vue');
        $file = new CodebaseTree([])->textFile($path);
        $texts = new FrontendTextReader()->textsOf($file->code, $path, 'domain/Notes/resources/js/ProgramValues.vue');
        $moved = array_filter($texts, static fn (ProjectText $text): bool => $text->isMoved());

        $this->assertSame(['Choose a label'], array_values(array_column($moved, 'text')));

        $left = array_filter($texts, static fn (ProjectText $text): bool => $text->text === 'Bright Large Class');

        $this->assertCount(1, $left);
        $this->assertSame('code destination cannot be followed', array_values($left)[0]->reason->get());
        $this->assertNotContains('Internal request value', array_column($moved, 'text'));

        $request = array_filter($texts, static fn (ProjectText $text): bool => $text->text === 'Internal request value');

        $this->assertCount(1, $request);
        $this->assertSame('code destination cannot be followed', array_values($request)[0]->reason->get());
    }
}
