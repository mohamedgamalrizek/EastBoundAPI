@extends('backend.partials.master')
@section('title') {{ $leadListTitle ?? 'Leads' }} @endsection
@section('maincontent')
<x-page :title="$leadListTitle ?? 'Leads'" :breadcrumb="['CRM', $leadListTitle ?? 'Leads']">
    <x-slot:action>
        @if(hasPermission('lead_read'))
            <a href="{{ route('crm.deleted-leads') }}" class="btn btn-outline-secondary">Deleted Leads</a>
        @endif
        @if(hasPermission('report_read') || hasPermission('dmc_marketing_read'))
            <a href="{{ route(hasPermission('dmc_marketing_read') ? 'dmc.lead-performance' : 'report.leads') }}" class="btn btn-outline-primary">Languages & Websites Report</a>
        @endif
        @if(hasPermission('lead_create'))
        <a href="{{ route('crm.leads.create') }}" class="btn btn-primary"><i class="fa fa-plus mr-1"></i> Add Lead</a>
        @endif
    </x-slot:action>

    @isset($filterOptions)
        @include('backend.crm._lead-filters')
    @endisset

    <div class="row"><div class="col-12">
        <div class="tv-card">
            <div class="tv-card-head"><h4 class="title-site mb-0">{{ $leadListTitle ?? 'All Leads' }}</h4></div>
            <div class="tv-card-body">
                <div class="table-responsive">
                    <table class="table table-responsive-sm">
                        <thead class="bg">
                            <tr><th>Contact</th><th>Interest</th><th>Source</th><th>Lang/Coun</th><th>CSource</th><th>Dates</th><th>Travelers</th><th>Budget</th><th>Stage</th><th>Owner</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            @forelse($leads as $key => $lead)
                            <tr id="row_{{ $lead->id }}">
                                <td>
                                    <a href="{{ route('crm.leads.show', $lead->id) }}">{{ $lead->name }}</a>
                                    <div class="text-muted"><small>{{ $lead->phone ?: '—' }}</small></div>
                                    <div class="text-muted"><small>{{ $lead->email ?: '—' }}</small></div>
                                </td>
                                <td>
                                    <div>{{ $lead->interest ?: '—' }}</div>
                                    <small class="d-block text-muted">Subject: {{ $lead->subject ?: '—' }}</small>
                                    <small class="d-block text-muted">Destinations: {{ $lead->destinations ?: '—' }}</small>
                                </td>
                                <td><div>{{ $lead->source }}</div><small class="text-muted">{{ $lead->website ?: '—' }}</small></td>
                                <td><div>{{ $lead->language ?: '—' }}</div><small class="text-muted">{{ $lead->country ?: '—' }}</small></td>
                                <td>{{ $lead->campaign_source ?: '—' }}</td>
                                <td>
                                    <div>{{ $lead->from_date?->format('Y-m-d') ?? '—' }} → {{ $lead->to_date?->format('Y-m-d') ?? '—' }}</div>
                                    <small class="text-muted">Days: {{ $lead->duration ?? '—' }}</small>
                                </td>
                                <td><div>Adults: {{ $lead->adults ?? '—' }}</div><small class="text-muted">Children: {{ $lead->children ?? '—' }}</small></td>
                                <td><div>{{ currency_symbol() }}{{ number_format($lead->value, 2) }}</div><small class="text-muted">Budget: {{ $lead->budget ?: '—' }}</small></td>
                                <td>{!! $lead->stageBadge() !!}</td>
                                <td>{{ $lead->owner ?? '—' }}</td>
                                <td>
                                    <div class="input-group">
                                        <div class="input-group-prepend be-addon">
                                            <div class="d-flex align-items-center flex-wrap tv-action-gap">
                                                <a href="{{ route('crm.leads.show', $lead->id) }}" class="btn btn-sm btn-outline-secondary" title="View"><i class="fa fa-eye"></i></a>
                                                @if(hasPermission('lead_assign'))
                                                <button type="button" class="btn btn-sm btn-outline-secondary" data-toggle="modal" data-target="#assignLeadModal"
                                                    data-url="{{ route('crm.leads.assign', $lead->id) }}" data-name="{{ $lead->name }}" data-assigned="{{ $lead->assigned_to }}"
                                                    title="Assign lead" aria-label="Assign {{ $lead->name }}"><i class="fa fa-user-plus" aria-hidden="true"></i></button>
                                                @endif
                                                @if($lead->customer_id && hasPermission('customer_read'))
                                                <a href="{{ route('customer.workspace', $lead->customer_id) }}" class="btn btn-sm btn-outline-primary">Customer Details</a>
                                                @elseif(!$lead->customer_id && hasPermission('dmc_sales_create'))
                                                <a href="{{ route('dmc.quotations.create', ['lead_id' => $lead->id]) }}" class="btn btn-sm btn-outline-primary" title="Create quotation for {{ $lead->name }}"><i class="fa fa-file-text-o mr-1" aria-hidden="true"></i>Quotation</a>
                                                @endif
                                                @if(hasPermission('lead_update'))
                                                <a href="{{ route('crm.leads.edit', $lead->id) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fa fa-edit"></i></a>
                                                @endif
                                                @if(hasPermission('lead_update') && hasPermission('customer_create'))
                                                    @if($lead->customer_id)
                                                        <span class="badge badge-success">Customer</span>
                                                    @else
                                                        <form method="POST" action="{{ route('crm.leads.convert.customer', $lead->id) }}" class="d-inline">
                                                            @csrf
                                                            <button type="submit" class="btn btn-sm btn-outline-success">Switch to Customer</button>
                                                        </form>
                                                    @endif
                                                @endif
                                                @if(hasPermission('lead_delete'))
                                                <a class="btn btn-sm btn-outline-danger" href="{{ route('crm.leads.delete', $lead->id) }}"
                                                    onclick="tryDelete(event)"
                                                    data-remove-id="row_{{ $lead->id }}"
                                                    data-title="Delete" data-text="This lead will move to Deleted Leads and can be restored."
                                                    data-confirm-button-text="Delete" data-cancel-button-text="Cancel"><i class="fa fa-trash"></i></a>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <x-nodata-found :colspan="13" />
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if(count($leads))
                <x-paginate-show :items="$leads" />
                @endif
            </div>
        </div>
    </div></div>
</x-page>
@if(hasPermission('lead_assign'))
    @include('backend.crm._lead-assign-modal')
@endif
@endsection
