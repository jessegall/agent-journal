<?php

declare(strict_types=1);

namespace Tests\Machinery\Web;

use App\Http\Requests\DataFormRequest;
use Domain\Sequences\Dtos\SequenceStep;
use Domain\Sequences\Http\Requests\SaveSequenceRequest;
use Domain\Sequences\SequencesDomain;
use Illuminate\Validation\ValidationException;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

/**
 * A data form request checks the form against its value's rules and reads the value from it: a field whose property
 * has a default may be left out or sent as null and takes its default, and a field left out is refused as missing.
 */
#[TestsMachinery(DataFormRequest::class)]
final class DataFormRequestTest extends TestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(SequencesDomain::class);
    }

    public function test_a_field_sent_as_null_takes_its_default_and_nested_values_are_read(): void
    {
        $edit = $this->checked(['name' => 'Release', 'version' => null, 'steps' => [$this->step()]])->toData();

        $this->assertSame(0, $edit->version);
        $this->assertEquals([new SequenceStep('build', 'Build', 'held', 'green')], $edit->steps);
    }

    public function test_a_required_field_left_out_is_refused_as_missing_by_its_name(): void
    {
        try {
            $this->checked(['steps' => [$this->step()]]);
            $this->fail('A form without its name was accepted.');
        } catch (ValidationException $refused) {
            $this->assertSame([trans('validation.required', ['attribute' => 'name'])], $refused->errors()['name']);
        }
    }

    /**
     * @param  array<string, mixed>  $form
     */
    private function checked(array $form): SaveSequenceRequest
    {
        $request = SaveSequenceRequest::create('/sequences', 'POST', $form);
        $request->setContainer($this->app)->setRedirector($this->app->make('redirect'));
        $request->validateResolved();

        return $request;
    }

    /**
     * @return array<string, string>
     */
    private function step(): array
    {
        return ['id' => 'build', 'title' => 'Build', 'runs_when' => 'held', 'done_when' => 'green'];
    }
}
