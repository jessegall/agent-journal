<?php

declare(strict_types=1);

namespace Tests\Engine\Drivers;

use App\Engine\Drivers\Accounts\Validation\AccountProviderRuleInferrer;
use Domain\Profiles\Data\UpdateProfileData;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AccountProviderRuleInferrer::class)]
final class AccountProviderRuleInferrerTest extends EngineTestCase
{
    public function test_the_key_of_a_provider_passes_and_any_other_value_is_refused_in_words(): void
    {
        $this->assertSame('codex', UpdateProfileData::validateAndCreate(['driver' => 'codex'])->driver->key());

        foreach (['made-up', ['codex']] as $driver) {
            try {
                UpdateProfileData::validateAndCreate(['driver' => $driver]);

                $this->fail('A provider the journal does not have went through.');
            } catch (ValidationException $refused) {
                $this->assertSame(['driver'], $refused->validator->errors()->keys());
            }
        }
    }
}
