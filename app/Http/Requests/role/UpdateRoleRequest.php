<?php

namespace App\Http\Requests\role;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRoleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules()
    {
        return [
            'id'            => ['required', 'exists:roles,id'],
            'name'          => ['required', 'string', 'max:60', 'unique:roles,name,' . $this->input('id')],
            'status'        => ['required', \Illuminate\Validation\Rule::in(array_keys(config('site.status.default')))],
            'permissions'   => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'string', 'distinct', \Illuminate\Validation\Rule::in(\App\Models\Permission::whereNotIn('attribute', \App\Support\DmcModules::EXCLUDED)->get()->flatMap(fn ($permission) => array_values($permission->keywords ?? []))->all())],
        ];
    }

    public function messages()
    {
        return [
            'permissions.required' => ___('alert.select_at_least_one_permission'),
            'permissions.min'      => ___('alert.select_at_least_one_permission'),
        ];
    }
}
