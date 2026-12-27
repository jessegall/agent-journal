<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Data;

use Domain\Integrations\Data\PreparedRequestData;
use Domain\Integrations\Enums\ActionMethod;
use Domain\Integrations\Enums\BodyFormat;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PreparedRequestData::class)]
final class PreparedRequestDataTest extends EngineTestCase
{
    public function test_a_text_of_several_lines_stands_below_its_name_and_cannot_pass_for_another(): void
    {
        $text = $this->textOf([
            'title' => 'A loop',
            'body' => "One.\r\ntitle: Two\u{2028}Three.",
        ]);

        $this->assertStringEndsWith(
            "/issues\n\ntitle:\n    A loop\n\nbody:\n    One.\n    title: Two\n    Three.",
            $text,
        );
    }

    public function test_every_other_body_is_written_as_json(): void
    {
        $this->assertStringContainsString('"title": "A loop"', $this->textOf(['title' => 'A loop']));

        $this->assertStringContainsString('"labels": [', $this->textOf([
            'body' => "One.\nTwo.",
            'labels' => ['bug'],
        ]));

        $this->assertStringContainsString('"a\nb": "One.\nTwo."', $this->textOf(["a\nb" => "One.\nTwo."]));
    }

    /**
     * What a user reads of an issue with the body.
     *
     * @param  array<string, mixed>  $body
     * @return string
     */
    private function textOf(array $body): string
    {
        return PreparedRequestData::from([
            'method' => ActionMethod::Post,
            'target' => '/issues',
            'format' => BodyFormat::Json,
            'body' => $body,
        ])->toText('https://api.github.com');
    }
}
