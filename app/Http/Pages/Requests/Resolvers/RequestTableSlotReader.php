<?php

declare(strict_types=1);

namespace App\Http\Pages\Requests\Resolvers;

use App\Http\Pages\Requests\Partials\RequestTable;
use App\Web\Contracts\SlotReader;
use App\Web\Creation\Exceptions\InvalidSurfacePolicy;
use App\Web\Creation\SurfaceContext;
use App\Web\Creation\SurfacePayload;
use App\Web\Declarations\ComponentSlot;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;

final readonly class RequestTableSlotReader implements SlotReader
{
    public function __construct(private Redirector $redirect) {}

    public function validate(SurfaceContext $context, ComponentSlot $slot): RequestTableInput
    {
        $policy = $context->tableSlot();

        $names = [
            'search' => $policy->search,
            'status' => $policy->status,
            'sort' => $policy->sort,
            'page' => $policy->page,
        ];

        $fields = [];
        $private = $context->privateSlotFields($slot->path);

        foreach ($names as $field => $name) {
            $value = $policy->isPrivate ? ($private[$name] ?? null) : $context->queryValue($name);

            if ($value !== null) {
                $fields[$field] = $value;
            }
        }

        if (is_string($fields['search'] ?? null)) {
            $fields['search'] = trim($fields['search']) === '' ? null : trim($fields['search']);
        }

        try {
            $input = new SurfacePayload($context, $fields)->validatedInput(RequestTableInput::class);
        } catch (ValidationException $failure) {
            $errors = [];

            foreach ($failure->errors() as $field => $messages) {
                $errors[$this->fieldName($context, $slot, $names[$field] ?? $field)] = $messages;
            }

            throw ValidationException::withMessages($errors);
        }

        if ($input->page > $policy->maxPage) {
            $field = $this->fieldName($context, $slot, $policy->page);

            throw ValidationException::withMessages([$field => 'Enter a page within the allowed range.']);
        }

        return $input;
    }

    public function read(SurfaceContext $context, ComponentSlot $slot): RequestTable
    {
        $policy = $context->tableSlot();
        $input = $context->validatedSlotInput(RequestTableInput::class);
        $table = RequestTable::hydrate(new SurfacePayload($context, ['key' => 'requests']));
        $rows = $table->rows();
        $keys = array_column($rows, 'id');

        if (count($rows) > $policy->size || in_array('', $keys, true) || count(array_unique($keys)) !== count($rows)) {
            throw InvalidSurfacePolicy::at($slot->path, 'The table produced too many rows or a repeated row key.');
        }

        $page = $table->view->paging->page;

        if (! $policy->isPrivate && $context->window === null && $page !== $input->page) {
            throw new HttpResponseException($this->redirect->to($context->fullUrlWith($policy->page, $page)));
        }

        return $table;
    }

    private function fieldName(SurfaceContext $context, ComponentSlot $slot, string $field): string
    {
        $instance = $context->window?->name();

        if ($context->tableSlot()->isPrivate) {
            return "{$instance}.{$slot->path}.{$field}";
        }

        return $field;
    }
}
