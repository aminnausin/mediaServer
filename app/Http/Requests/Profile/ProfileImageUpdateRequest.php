<?php

namespace App\Http\Requests\Profile;

use App\Models\UserProfile;
use App\Rules\ImageUpdateRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ProfileImageUpdateRequest extends FormRequest {
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool {
        return Gate::allows('editor');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array {
        return [
            'type' => ['required', Rule::in(UserProfile::getEditableImageTypes())],
            'mode' => ['required', Rule::in(['existing', 'upload', 'url', 'remove'])],
            ...ImageUpdateRules::base(),
        ];
    }
}
