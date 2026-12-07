<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;


class StoreAssetItemRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'asset_id'=>[
                'required',
                'integer',
                Rule::exists('assets','asset_id')
                ->where('asset_type','loan'),
            ],
            'management_no'=>[
                'required',
                'string',
                'max:64',
                'unique:asset_items,management_no',
            ],
            'serial_no'=>[
                'nullable',
                'max:128',
                'string',
             'unique:asset_items,serial_no',
            ],
            'acquired_on'=>[
                'nullable',
                'date',
                'before_or_equal:today'
            ],
            'note'=>[
                'nullable',
                'string',
                'max:1000',
            ]
        ];
    }
}
