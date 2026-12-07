<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssetItemRequest extends FormRequest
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
        $assetItem = $this->route('assetItem');
        return [
            'management_no' => [
                'required',
                'string',
                'max:64',
                Rule::unique('asset_items', 'management_no')
                    ->ignore($assetItem->asset_item_id, 'asset_item_id'),
            ],
            'serial_no' => [
                'nullable',
                'max:128',
                'string',
                Rule::unique('asset_items', 'serial_no')
                    ->ignore($assetItem->asset_item_id, 'asset_item_id'),
            ],
            'acquired_on' => [
                'nullable',
                'date',
                'before_or_equal:today'
            ],
            'note' => [
                'nullable',
                'string',
                'max:1000',
            ]
        ];
    }
}
