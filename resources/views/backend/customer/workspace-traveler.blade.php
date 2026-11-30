<form method="POST" action="{{ route('customer.workspace.traveler', $customer->id) }}" class="mt-3">
@csrf
@if($traveler)<input type="hidden" name="traveler_id" value="{{ $traveler->id }}">@endif
<fieldset @disabled(!hasPermission('customer_update'))>
<div class="row">
@foreach(['name' => 'Name', 'nationality' => 'Nationality', 'dob' => 'Date of birth'] as $field => $label)
<div class="col-md-4 mb-3"><label for="traveler-{{ $traveler?->id ?? 'new' }}-{{ $field }}">{{ $label }}</label><input id="traveler-{{ $traveler?->id ?? 'new' }}-{{ $field }}" class="form-control" name="{{ $field }}" type="{{ $field === 'dob' ? 'date' : 'text' }}" value="{{ old('traveler_id') == $traveler?->id ? old($field, $field === 'dob' ? $traveler?->dob?->format('Y-m-d') : $traveler?->$field) : ($field === 'dob' ? $traveler?->dob?->format('Y-m-d') : $traveler?->$field) }}" @required($field === 'name') maxlength="255"></div>
@endforeach
<div class="col-md-4 mb-3"><label>Relationship<select name="relation" class="form-control">@foreach(['Self','Spouse','Child','Parent','Other'] as $relation)<option @selected($traveler?->relation === $relation)>{{ $relation }}</option>@endforeach</select></label></div>
<div class="col-md-4 mb-3"><label>Status<select name="status" class="form-control">@foreach(['Active','Inactive'] as $status)<option @selected($traveler?->status === $status)>{{ $status }}</option>@endforeach</select></label></div>
</div>
@if(hasPermission('customer_update'))<button class="btn btn-primary">{{ $traveler ? 'Save traveler' : 'Add traveler' }}</button>@endif
</fieldset></form>
