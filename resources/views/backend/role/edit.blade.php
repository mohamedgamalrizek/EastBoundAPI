@extends('backend.partials.master')
@section('title')
{{ ___('label.role') }} {{ ___('label.edit') }}
@endsection
@section('maincontent')
<div class="container-fluid  dashboard-content">
    <div class="row">
        <div class="col-xl-12 col-lg-12 col-md-12 col-sm-12 col-12">
            <div class="page-header">
                <div class="page-breadcrumb">
                    <nav aria-label="breadcrumb">
                        <x-breadcrumbs :items="[___('label.dashboard'), ___('menus.user'), ___('label.role'), ___('label.edit')]" />
                    </nav>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="tv-card">
                <div class="card-header">
                    <h4 class="title-site"> {{ ___('label.edit_role') }}</h4>
                </div>
                <div class="tv-card-body">
                    <form action="{{ route('role.update', ['id' => $role->id]) }}" method="POST" enctype="multipart/form-data" id="basicform">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="id" value="{{ $role->id }}">

                        <div class="row">

                            <div class="col-12 col-md-6 form-group">
                                <label class=" label-style-1" for="name">{{ ___('label.name') }}</label>
                                <span class="text-danger">*</span>
                                <input id="name" type="text" name="name" data-parsley-trigger="change" placeholder="{{ ___('placeholder.enter_role_name') }}" autocomplete="off" class="form-control input-style-1" value="{{ old('name', $role->name) }}" required>
                                @error('name') <span class="text-danger mt-2">{{ $message }}</span> @enderror
                            </div>

                            <div class="col-12 col-md-6 form-group">
                                <label class=" label-style-1" for="status">{{ ___('label.status') }}</label>
                                <span class="text-danger">*</span>
                                <select name="status" class="form-control input-style-1 select2">
                                    @foreach(config('site.status.default') as $key => $status)

                                    <option value="{{ $key }}" @selected(old('status', @$role->status->value)==$key)>{{ ___('label.'.$status) }}</option>
                                    @endforeach
                                </select>
                                @error('status') <small class="text-danger mt-2">{{ $message }}</small> @enderror
                            </div>

                            <div class="col-12 mt-4">
                                @error('permissions')
                                <small class="text-danger d-block mb-2">{{ $message }}</small>
                                @enderror
                                @include('backend.role.permission-picker', ['selectedPermissions' => session()->hasOldInput() ? old('permissions', []) : ($role->permissions ?? [])])

                            </div>
                        </div>


                        <div class="j-create-btns mt-4 pt-4">
                            <div class="drp-btns">
                                <button type="submit" class="j-td-btn">{{ ___('label.save_change') }}</button>
                                <a href="{{ route('role.index') }}" class="j-td-btn btn-red"> <span>{{ ___('label.cancel') }}</span> </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection()

@push('scripts')
<script src="{{ asset('backend/js/roles/roles.js') }}"></script>
@endpush



