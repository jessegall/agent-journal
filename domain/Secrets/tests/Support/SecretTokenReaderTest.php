<?php

declare(strict_types=1);

namespace Domain\Secrets\Tests\Support;

use Domain\Secrets\Support\SecretTokenReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SecretTokenReader::class)]
final class SecretTokenReaderTest extends EngineTestCase
{
    use SeedsSecrets;

    public function test_the_token_of_a_saved_secret_is_found_once_with_its_name_and_other_marks_are_not(): void
    {
        $this->actor();
        $this->fakeSecrets();

        $secret = $this->savedSecret('made-up-value');
        $token = $secret->token();

        $command = "login '{$token}' {$token} [[task:{$secret->id}]] [[secret:no]]";
        $found = $this->domain(SecretTokenReader::class)->tokensIn($command);

        $this->assertSame([$token => "secret:{$secret->id}"], $found);
    }
}
