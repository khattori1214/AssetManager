<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;


class ChangeAssetItemStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return True;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status'=>[
                'required',
                'string',
                Rule::in(['available','loaned','repairing','disposed']),
            ],
            'disposed_on'=>[
                'nullable',
                'required_if:status,disposed',
                'date'
            ]
        ];
    }

    public function messages(): array
    {
        return [
            'disposed_on.required_if' => '廃棄日を入力してください。',
        ];
    }
}
