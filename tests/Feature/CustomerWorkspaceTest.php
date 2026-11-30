<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use App\Services\Customer\CustomerWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_conversion_opens_workspace_and_every_authorized_section_renders(): void
    {
        $this->seed();
        $user = User::where('email', 'superadmin@bugbuild.com')->firstOrFail();
        $user->permissions = ['dashboard_read', 'customer_read', 'customer_create', 'customer_update', 'customer_view_all', 'lead_read', 'lead_update', 'lead_view_all', 'opportunity_read', 'opportunity_create', 'opportunity_view_all', 'dmc_sales_read', 'dmc_sales_create', 'dmc_operations_read', 'dmc_procurement_read', 'accounting_read', 'booking_read', 'hotel_read', 'transport_read', 'crm_read', 'support_read'];
        $user->save();
        $this->actingAs($user)->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $lead = Lead::create(['name' => 'Workspace customer', 'stage' => 'New', 'assigned_to' => $user->id]);
        $response = $this->post(route('crm.leads.convert.customer', $lead->id));
        $customer = Customer::findOrFail($lead->fresh()->customer_id);
        $response->assertRedirect(route('customer.workspace', $customer->id));
        $sections = app(CustomerWorkspace::class)->sections($customer);
        foreach (array_merge(['overview', 'travelers', 'documents'], array_keys($sections)) as $tab) {
            $this->get(route('customer.workspace', ['id' => $customer->id, 'tab' => $tab]))->assertOk()->assertSee('Workspace customer');
        }
        $this->get(route('crm.leads'))->assertOk()->assertSee(route('customer.workspace', $customer->id), false);
        $this->get(route('customer.workspace', ['id' => $customer->id, 'tab' => 'invalid']))->assertNotFound();
    }

    public function test_private_uploads_and_traveler_updates_cannot_cross_customers(): void
    {
        $this->seed();
        Storage::fake('local');
        $user = User::where('email', 'superadmin@bugbuild.com')->firstOrFail();
        $user->permissions = ['dashboard_read', 'customer_read', 'customer_create', 'customer_update', 'customer_view_all', 'lead_read', 'lead_update', 'lead_view_all', 'opportunity_read', 'opportunity_create', 'opportunity_view_all', 'dmc_sales_read', 'dmc_sales_create', 'dmc_operations_read', 'dmc_procurement_read', 'accounting_read', 'booking_read', 'hotel_read', 'transport_read', 'crm_read', 'support_read'];
        $user->save();
        $this->actingAs($user)->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $customer = Customer::create(['name' => 'First', 'assigned_to' => $user->id]);
        $other = Customer::create(['name' => 'Second', 'assigned_to' => $user->id]);
        $traveler = $other->travelers()->create(['name' => 'Other traveler', 'relation' => 'Self', 'status' => 'Active']);
        $this->post(route('customer.workspace.traveler', $customer->id), [
            'traveler_id' => $traveler->id, 'name' => 'Changed', 'relation' => 'Self', 'status' => 'Active',
        ])->assertNotFound();
        $this->post(route('customer.workspace.upload', $customer->id), [
            'title' => 'Passport', 'traveler_id' => $traveler->id, 'document' => UploadedFile::fake()->image('passport.jpg'),
        ])->assertNotFound();
        $this->post(route('customer.workspace.upload', $customer->id), [
            'title' => 'Passport', 'document' => UploadedFile::fake()->image('passport.jpg'),
        ])->assertSessionHas('success');
        $document = $customer->documents()->firstOrFail();
        Storage::disk('local')->assertExists($document->file_path);
        $this->get(route('customer.workspace.download', [$customer->id, $document->id]))->assertDownload('passport.jpg');
        $this->get(route('customer.workspace.download', [$other->id, $document->id]))->assertNotFound();
        $oldPath = $document->file_path;
        $this->put(route('customer.workspace.document.update', [$customer->id, $document->id]), [
            'title' => 'Renewed passport', 'status' => 'Verified', 'document' => UploadedFile::fake()->image('renewed.jpg'),
        ])->assertSessionHas('success');
        $document->refresh();
        $this->assertSame('Pending', $document->status);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($document->file_path);
        $this->get(route('customer.workspace', ['id' => $customer->id, 'tab' => 'documents']))->assertOk()->assertSee('Renewed passport');
        $this->put(route('customer.workspace.document.update', [$other->id, $document->id]), [
            'title' => 'Wrong customer', 'status' => 'Verified',
        ])->assertNotFound();

        $this->post(route('customer.workspace.upload', $customer->id), [
            'title' => 'Bad file', 'document' => UploadedFile::fake()->create('script.html', 10, 'text/html'),
        ])->assertSessionHasErrors('document');
        $user->permissions = ['dashboard_read', 'customer_read'];
        $user->save();
        $this->post(route('customer.workspace.traveler', $customer->id), ['name' => 'No permission'])->assertForbidden();
        $this->get(route('customer.workspace', ['id' => $customer->id, 'tab' => 'invoices']))->assertNotFound();
        $other->assigned_to = null;
        $other->save();
        $this->get(route('customer.workspace', $other->id))->assertNotFound();
    }
}
