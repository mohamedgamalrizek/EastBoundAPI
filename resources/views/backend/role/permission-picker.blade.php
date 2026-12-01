@php
    $descriptions = json_decode(file_get_contents(lang_path('en/permissions.json')), true);
@endphp
<div class="permission-picker">
    <h5>{{ ___('permissions.picker_title') }}</h5>
    <p class="text-muted">{{ ___('permissions.picker_help') }}</p>
    <div class="alert alert-info">
        {{ ___('permissions.scope_note') }}<br>{{ ___('permissions.conversion_note') }}
    </div>
    <label for="permission-search">{{ ___('permissions.search_permissions') }}</label>
    <input type="search" id="permission-search" class="form-control mb-3" placeholder="{{ ___('permissions.search_permissions') }}">
    <p role="status">{{ ___('permissions.selected_count') }}: <strong id="permission-count">0</strong></p>
    @error('permissions.*') <p class="text-danger">{{ $message }}</p> @enderror
    <p id="permission-empty" class="text-muted" hidden>{{ ___('permissions.no_results') }}</p>
    <div class="permission-table">
        @foreach ($permissions as $permission)
            <section class="permission-module border rounded p-3 mb-3" data-permission-module>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">{{ ___('permissions.'.$permission->attribute) }}</h5>
                    <label class="mb-0 small"><input type="checkbox" class="module-toggle"> {{ ___('permissions.select_module') }} <span class="module-count"></span></label>
                </div>
                <div class="row">
                    @foreach ($permission->keywords as $key => $keyword)
                        @php
                            $descriptionKey = $keyword.'_description';
                            $sensitive = str_contains($keyword, 'delete') || str_contains($keyword, 'assign') || str_contains($keyword, 'view_all') || $keyword === 'permission_update';
                        @endphp
                        <div class="col-12 col-md-6 col-xl-4 mb-3">
                            <label class="d-block border rounded p-3 h-100" for="permission_{{ $keyword }}">
                                <input type="checkbox" id="permission_{{ $keyword }}" class="common-key" name="permissions[]" value="{{ $keyword }}" @checked(in_array($keyword, $selectedPermissions, true))>
                                <strong>{{ ___('permissions.'.$key) }} — {{ ___('permissions.'.$permission->attribute) }}</strong>
                                <span class="d-block small text-muted mt-2">{{ ___('permissions.'.(isset($descriptions[$descriptionKey]) ? $descriptionKey : (isset($descriptions[$key.'_action_description']) ? $key.'_action_description' : 'action_description'))) }}</span>
                                @if($sensitive)<span class="d-block small text-warning mt-2">{{ ___('permissions.danger_note') }}</span>@endif
                                <span class="d-block small text-muted mt-2" dir="ltr">{{ $keyword }}</span>
                            </label>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</div>
