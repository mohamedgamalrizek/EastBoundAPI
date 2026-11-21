<?php

namespace App\Http\Requests\Dmc;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveWorkflowRequest extends FormRequest
{
    public function authorize(): bool
    {
        $module = config('dmc-modules.'.$this->route('module'));
        if (! $module) {
            return false;
        }
        $permission = $module['write_permission'] ?? $module['permission'].($this->isMethod('POST') ? '_create' : '_update');

        return $this->user()?->can_access($permission) ?? false;
    }

    public function rules(): array
    {
        $module = config('dmc-modules.'.$this->route('module'));
        $rules = collect($module['fields'])->mapWithKeys(fn ($field, $name) => [
            $name => isset($field['permission']) && ! $this->user()->can_access($field['permission']) ? ['missing'] : $field['rules'],
        ])->all();
        if (isset($rules['lead_id'])) {
            $rules['lead_id'][] = Rule::exists('leads', 'id')->where(fn ($query) => \App\Support\LeadAccess::constrain($query)->whereNull('deleted_at'));
        }
        if ($this->route('module') === 'quotations') {
            $rules += [
                'items' => ['required', 'array', 'min:1', 'max:200'],
                'items.*' => ['array:service_type,description,supplier_id,service_date,quantity,unit_cost,unit_price'],
                'items.*.service_type' => ['required', Rule::in(['hotel', 'transport', 'guide', 'activity', 'domestic_flight'])],
                'items.*.description' => ['required', 'string', 'max:1000'],
                'items.*.supplier_id' => ['nullable', 'integer', function ($attribute, $value, $fail) {
                    $service = $this->input(str_replace('.supplier_id', '.service_type', $attribute));
                    $type = is_string($service) ? (\App\Models\Supplier::SERVICE_TYPES[$service] ?? null) : null;
                    if (! $type || ! \App\Models\Supplier::whereKey($value)->where('type', $type)->exists()) {
                        $fail('The selected vendor does not provide this service.');
                    }
                }],
                'items.*.service_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on', 'before_or_equal:ends_on'],
                'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
                'items.*.unit_cost' => ['required', 'numeric', 'min:0', 'max:9999999'],
                'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            ];
        }
        if ($this->route('module') === 'websites') {
            foreach (['name', 'slug', 'domain'] as $field) {
                $rules[$field][] = Rule::unique('dmc_websites', $field)->ignore($this->route('record'));
            }
        }
        if ($this->route('module') === 'campaign-spends') {
            $rules['reference'][] = Rule::unique('dmc_campaign_spends', 'reference')
                ->where(fn ($query) => $query->where('campaign_id', $this->input('campaign_id'))->where('website_id', $this->input('website_id')))
                ->ignore($this->route('record'));
        }
        foreach (['vendor-payments' => 'paid_on', 'vendor-bills' => 'issued_on', 'trip-expenses' => 'spent_on', 'campaign-spends' => 'spent_on'] as $module => $field) {
            if ($this->route('module') === $module) {
                $rules[$field][] = 'before_or_equal:today';
            }
        }

        if ($this->isMethod('POST') && in_array($this->route('module'), ['quotations', 'opportunities'])) {
            $rules['quotation_lead_id'] = ['nullable', 'integer', function ($attribute, $value, $fail) {
                if (! $this->user()->can_access('lead_read') || ! \App\Models\Lead::whereKey($value)->exists()) {
                    $fail('The selected lead is not available.');
                }
            }];
            if ($this->filled('quotation_lead_id')) {
                if ($this->route('module') === 'quotations') {
                    $rules['opportunity_id'][] = Rule::exists('dmc_opportunities', 'id')->where(fn ($query) => $query
                        ->where('lead_id', $this->input('quotation_lead_id'))->whereNotIn('stage', ['Won', 'Lost']));
                } else {
                    $rules['lead_id'][] = 'required';
                    $rules['lead_id'][] = 'same:quotation_lead_id';
                }
            }
            if ($this->route('module') === 'opportunities') {
                $rules['continue_to_quotation'] = ['nullable', 'boolean'];
                if ($this->boolean('continue_to_quotation')) $rules['quotation_lead_id'][] = 'required';
            }
        }
        foreach (config('dmc-modules.'.$this->route('module').'.fields', []) as $name => $field) {
            if (($field['type'] ?? '') === 'relation' && isset($rules[$name])) {
                $model = $field['model'];
                $rules[$name][] = function ($attribute, $value, $fail) use ($model) {
                    if ($value !== null && ! $model::whereKey($value)->exists()) $fail('The selected record is not available.');
                };
            }
        }
        return $rules;
    }
}
