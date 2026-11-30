@extends('backend.partials.master')
@section('title', 'Customer Details — '.$customer->name)
@section('maincontent')
<x-page title="Customer Details" :breadcrumb="['CRM', 'Customers', $customer->name]">
    <div class="tv-card mb-3"><div class="tv-card-body d-flex flex-wrap align-items-center justify-content-between" style="gap:16px">
        <div><div class="text-muted">CUS-{{ str_pad($customer->id, 4, '0', STR_PAD_LEFT) }}</div><h3 class="mb-1">{{ $customer->name }}</h3><span>{{ $customer->phone ?: 'No phone' }} · {{ $customer->email ?: 'No email' }}</span></div>
        <div><span class="badge badge-light">{{ ucfirst($customer->status) }}</span> <span class="badge badge-light">{{ $customer->tier }}</span>
        @if(hasPermission('customer_update'))<a data-workspace-open href="{{ route('customer.edit', $customer->id) }}" class="btn btn-outline-primary ml-2">Edit customer</a>@endif</div>
    </div></div>
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="row">
        <div class="col-lg-3 mb-3"><nav class="tv-card p-2" aria-label="Customer sections">
            @foreach(['overview' => 'Overview', 'travelers' => 'Travelers', 'documents' => 'Passports & documents'] + collect($sections)->map(fn($section) => $section['title'])->all() as $key => $label)
                <a href="{{ route('customer.workspace', ['id' => $customer->id, 'tab' => $key]) }}" class="d-block rounded p-2 {{ $tab === $key ? 'bg-primary text-white' : 'text-body' }}" @if($tab === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav></div>
        <div class="col-lg-9">
            <div id="customer-workspace-content" class="tv-card"><div class="tv-card-body">
            @if($tab === 'overview')
                <h4>Customer overview</h4><p class="text-muted">Manage this customer's requests, sales, services and payments using the sections on the left.</p>
                <dl class="row"><dt class="col-sm-4">Assigned to</dt><dd class="col-sm-8">{{ $customer->assignedTo?->name ?: 'Unassigned' }}</dd><dt class="col-sm-4">Address</dt><dd class="col-sm-8">{{ $customer->address ?: '—' }}</dd><dt class="col-sm-4">Date of birth</dt><dd class="col-sm-8">{{ $customer->date_of_birth?->format('d M Y') ?: '—' }}</dd><dt class="col-sm-4">Notes</dt><dd class="col-sm-8" style="white-space:pre-wrap">{{ $customer->notes ?: '—' }}</dd></dl>
                <div class="d-flex flex-wrap" style="gap:12px">
                @foreach(['opportunities', 'quotations', 'invoices'] as $key)
                    @if(isset($sections[$key]))<a class="btn btn-outline-primary" href="{{ route('customer.workspace', ['id' => $customer->id, 'tab' => $key]) }}">{{ $sections[$key]['title'] }}</a>@endif
                @endforeach
                <a data-workspace-open class="btn btn-outline-secondary" href="{{ route('customer.show', $customer->id) }}">Profile, preferences & wallet</a>
                </div>
            @elseif($tab === 'travelers')
                <h4>Travelers</h4><p class="text-muted">Add the customer and companions. Passport files are uploaded in Passports & documents.</p>
                @foreach($travelers as $traveler)
                    <details class="border rounded p-3 mb-2"><summary>{{ $traveler->name }} · {{ $traveler->relation }} · {{ $traveler->status }}</summary>
                    @include('backend.customer.workspace-traveler', ['traveler' => $traveler])</details>
                @endforeach
                @if(hasPermission('customer_update'))<h5 class="mt-4">Add traveler</h5>@include('backend.customer.workspace-traveler', ['traveler' => null])@endif
            @elseif($tab === 'documents')
                <h4>Passports & documents</h4>
                @if(hasPermission('customer_update'))
                <form action="{{ route('customer.workspace.upload', $customer->id) }}" method="POST" enctype="multipart/form-data" class="border rounded p-3 mb-4">
                    @csrf
                    <label for="document-title">Document title</label><input id="document-title" name="title" class="form-control mb-3" value="{{ old('title') }}" placeholder="Passport — traveler name" required maxlength="255">
                    <label for="document-traveler">Document owner</label><select id="document-traveler" name="traveler_id" class="form-control mb-3"><option value="">Main customer — {{ $customer->name }}</option>@foreach($travelers as $traveler)<option value="{{ $traveler->id }}" @selected(old('traveler_id') == $traveler->id)>{{ $traveler->name }}</option>@endforeach</select>
                    <label for="customer-document">Upload image or PDF (up to 10 MB)</label><input id="customer-document" type="file" name="document" accept="image/jpeg,image/png,application/pdf" class="form-control mb-3" required>
                    <button class="btn btn-primary">Upload document</button>
                </form>@endif
                @forelse($documents as $document)
                    <div class="border rounded p-3 mb-2 d-flex flex-wrap justify-content-between" style="gap:10px"><div><strong>{{ $document->title }}</strong><div class="text-muted">{{ $travelers->firstWhere('id', $document->traveler_id)?->name ?: $customer->name }} · {{ $document->uploaded_on?->format('d M Y') }} · {{ $document->status }}</div></div>
                    @if($document->file_path)<a class="btn btn-outline-primary" href="{{ route('customer.workspace.download', [$customer->id, $document->id]) }}">Download</a>@else<span class="text-muted">No uploaded file</span>@endif</div>
                    @if(hasPermission('customer_update'))
                    <details class="mb-3"><summary>Edit / replace document</summary>
                        <form method="POST" action="{{ route('customer.workspace.document.update', [$customer->id, $document->id]) }}" enctype="multipart/form-data" class="p-3 border rounded">
                            @csrf @method('PUT')
                            <label>Title<input name="title" value="{{ $document->title }}" class="form-control mb-2" required maxlength="255"></label>
                            <label>Status<select name="status" class="form-control mb-2">@foreach(['Pending', 'Verified', 'Rejected'] as $status)<option @selected($document->status === $status)>{{ $status }}</option>@endforeach</select></label>
                            <label class="d-block">Replacement file (optional)<input type="file" name="document" accept="image/jpeg,image/png,application/pdf" class="form-control mb-2"></label>
                            <small class="d-block text-muted mb-2">Replacing a file resets its review status to Pending.</small><button class="btn btn-primary">Save document</button>
                        </form>
                    </details>@endif
                @empty<p class="text-muted">No documents yet.</p>@endforelse
                {{ $documents->links() }}
            @else
                @php $section = $sections[$tab]; $createUrl = $workspace->actionUrl($section, 'create'); $financial = in_array($tab, ['quotations', 'invoices', 'receipts', 'vendor-orders', 'vendor-bills', 'vendor-payments']); @endphp
                <div class="d-flex justify-content-between align-items-center mb-3"><h4 class="mb-0">{{ $section['title'] }}</h4>
                    @if($section['create'] && $createUrl && hasPermission($section['permission'].'_create'))<a data-workspace-open href="{{ $createUrl }}?customer_id={{ $customer->id }}" class="btn btn-primary">Add {{ $tab === 'quotations' ? 'quotation' : 'new' }}</a>@endif
                </div>
                @if(in_array($tab, ['sales-orders', 'trips']))<p class="text-muted">These records are created through the approved sales workflow. Open a record to manage its next steps.</p>@endif
                <div class="table-responsive"><table class="table"><thead><tr><th>Reference</th><th>Details</th><th>Status</th>@if($financial)<th>Amount</th>@endif
@if($tab === 'invoices')<th>Outstanding</th>@endif<th>Created</th><th>Actions</th></tr></thead><tbody>
                @forelse($records as $record)
                    <tr><td>{{ $record instanceof \App\Models\Dmc\SalesOrder ? $record->reference : '#'.$record->id }}</td><td>{{ $record->title ?? $record->invoice_no ?? $record->receipt_no ?? $record->subject ?? $record->name ?? $record->customer_name ?? $record->description ?? 'Record #'.$record->id }}</td><td>{{ $record->status ?? $record->stage ?? '—' }}</td>@if($financial)<td>{{ number_format((float) ($record->total_price ?? $record->amount ?? 0), 2) }}</td>@endif
@if($tab === 'invoices')<td>{{ number_format($record->dueAmount(), 2) }}</td>@endif<td>{{ $record->created_at?->format('d M Y') }}</td><td class="text-nowrap">
                        @if($url = $workspace->actionUrl($section, 'show', $record->id))<a data-workspace-open href="{{ $url }}" class="btn btn-sm btn-outline-primary">Open</a>@endif
                        @if(hasPermission($section['permission'].'_update') && (!str_starts_with($section['prefix'], 'dmc.') || (config('dmc-modules.'.$tab.'.editable') || config('dmc-modules.'.$tab.'.update_only'))))
                            @if($url = $workspace->actionUrl($section, 'edit', $record->id))<a data-workspace-open href="{{ $url }}" class="btn btn-sm btn-outline-secondary">Edit</a>@endif
                        @endif
                    </td></tr>
                @empty<tr><td colspan="{{ 5 + (int) $financial + (int) ($tab === 'invoices') }}" class="text-muted py-4">No {{ strtolower($section['title']) }} for this customer yet.</td></tr>@endforelse
                </tbody></table></div>{{ $records->links() }}
            @endif
            </div></div>
            <section id="customer-workspace-editor" class="tv-card" hidden aria-label="Customer record editor">
                <div class="tv-card-head d-flex align-items-center justify-content-between"><h4 id="workspace-editor-title" class="mb-0">Manage record</h4><button id="workspace-editor-close" type="button" class="btn btn-outline-secondary">Back to customer</button></div>
                <p id="workspace-loading" class="p-3" role="status">Loading…</p>
                <iframe id="customer-workspace-frame" name="customer-workspace-editor" title="Manage customer record" style="width:100%;height:75vh;border:0" hidden></iframe>
            </section>
        </div>
    </div>
</x-page>
@endsection
@push('scripts')
<script type="application/json" id="workspace-index-urls">{!! json_encode(collect($sections)->map(fn($section) => $workspace->actionUrl($section, 'index'))->filter()->push(route('customer.index'))->values(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<script src="{{ asset('backend/js/custom/customer_workspace.js') }}" data-customer-id="{{ $customer->id }}"></script>
@endpush
