<?php

namespace App\Http\Requests\Journal;

use Illuminate\Foundation\Http\FormRequest;

class StoreJournalRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'totalCredit' => 'required|numeric|min:1',
            'totalDebit' => 'required|numeric|min:1',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->totalCredit != $this->totalDebit) {
                $validator->errors()->add('totalCredit', 'Total Credit must equal Total Debit.');
                $validator->errors()->add('totalDebit', 'Total Debit must equal Total Credit.');
            }
        });
    }

//    public function messages(): array
//    {
//        return [
//            'total_amount.required' => 'The total amount is required.',
//            'total_amount.numeric' => 'The total amount must be a number.',
//            'total_amount.min' => 'The total amount must be at least 0.001.',
//        ];
//    }
}
