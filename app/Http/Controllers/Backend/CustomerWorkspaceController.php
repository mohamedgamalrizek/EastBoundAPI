<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\Customer\CustomerWorkspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CustomerWorkspaceController extends Controller
{
    public function show(Request $request, $id, CustomerWorkspace $workspace)
    {
        $customer = Customer::findOrFail($id);
        $sections = $workspace->sections($customer);
        $tab = $request->query('tab', 'overview');
        abort_unless(in_array($tab, ['overview', 'travelers', 'documents']) || isset($sections[$tab]), 404);
        $records = isset($sections[$tab]) ? $sections[$tab]['query']->latest('id')->paginate(15)->withQueryString() : null;
        $travelers = in_array($tab, ['travelers', 'documents']) ? $customer->travelers()->orderBy('name')->get() : collect();
        $documents = $tab === 'documents' ? $customer->documents()->latest('id')->paginate(15)->withQueryString() : null;
        return view('backend.customer.workspace', compact('customer', 'sections', 'tab', 'records', 'workspace', 'travelers', 'documents'));
    }

    public function traveler(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);
        $data = $request->validate([
            'traveler_id' => ['nullable', 'integer'], 'name' => ['required', 'string', 'max:255'],
            'relation' => ['required', Rule::in(['Self', 'Spouse', 'Child', 'Parent', 'Other'])],
            'nationality' => ['nullable', 'string', 'max:255'], 'dob' => ['nullable', 'date', 'before_or_equal:today'],
            'status' => ['required', Rule::in(['Active', 'Inactive'])],
        ]);
        $traveler = !empty($data['traveler_id']) ? $customer->travelers()->findOrFail($data['traveler_id']) : $customer->travelers()->make();
        unset($data['traveler_id']);
        $traveler->fill($data)->save();
        return back()->with('success', 'Traveler saved.');
    }

    public function upload(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'traveler_id' => ['nullable', 'integer'],
            'document' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ]);
        $traveler = !empty($data['traveler_id']) ? $customer->travelers()->findOrFail($data['traveler_id']) : null;
        $file = $request->file('document');
        $path = $file->store('private/customer-documents/'.$customer->id, 'local');
        abort_unless($path, 500, 'Unable to store document.');
        try {
            $document = $customer->documents()->make([
                'title' => $data['title'], 'type' => strtoupper($file->extension()),
                'file_label' => $file->getClientOriginalName(), 'uploaded_on' => today(), 'status' => 'Pending',
            ]);
            $document->forceFill(['file_path' => $path, 'traveler_id' => $traveler?->id])->save();
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($path);
            throw $error;
        }
        return back()->with('success', 'Document uploaded.');
    }

    public function updateDocument(Request $request, $id, $document)
    {
        $customer = Customer::findOrFail($id);
        $document = $customer->documents()->findOrFail($document);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(['Pending', 'Verified', 'Rejected'])],
            'document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ]);
        $oldPath = $document->file_path;
        $newPath = null;
        if ($request->hasFile('document')) {
            $file = $request->file('document');
            $newPath = $file->store('private/customer-documents/'.$customer->id, 'local');
            abort_unless($newPath, 500, 'Unable to store document.');
            $document->forceFill(['file_path' => $newPath, 'file_label' => $file->getClientOriginalName(),
                'type' => strtoupper($file->extension()), 'uploaded_on' => today()]);
            $data['status'] = 'Pending';
        }
        try {
            $document->fill(['title' => $data['title'], 'status' => $data['status']])->save();
        } catch (\Throwable $error) {
            if ($newPath) Storage::disk('local')->delete($newPath);
            throw $error;
        }
        if ($newPath && $oldPath) Storage::disk('local')->delete($oldPath);
        return back()->with('success', 'Document updated.');
    }

    public function download($id, $document)
    {
        $customer = Customer::findOrFail($id);
        $document = $customer->documents()->findOrFail($document);
        abort_unless($document->file_path && Storage::disk('local')->exists($document->file_path), 404);
        return Storage::disk('local')->download($document->file_path, basename($document->file_label));
    }
}
