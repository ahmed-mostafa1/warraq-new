<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMemberRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $memberId = $this->route('member')?->id ?? $this->route('id');

        return [
            'name' => ['required', 'string', 'max:150'],
            'national_id' => [
                'nullable',
                'string',
                Rule::unique('members', 'national_id')->ignore($memberId),
            ],
            'gender' => ['nullable', 'in:male,female'],
            'dob' => ['nullable', 'date', 'before_or_equal:today'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'unit' => ['nullable', 'string'],
            'membership_type' => ['nullable', 'string'],
            'status' => ['required', 'in:active,inactive'],
            'financial_support' => ['boolean'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
