<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadCustomerConversionTest extends TestCase
{
    use RefreshDatabase;

    public function test_conversion_copies_contact_data_and_is_repeat_safe(): void
    {
        $this->seed();
        $user = User::where('email', 'superadmin@bugbuild.com')->firstOrFail();
        $user->permissions = ['dashboard_read', 'lead_read', 'lead_update', 'customer_create', 'customer_view_all'];
        $user->save();
        $this->actingAs($user);
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $lead = Lead::create([
            'name' => 'Conversion Test', 'email' => 'conversion@example.com',
            'phone' => '0123456789', 'notes' => 'Travel notes', 'stage' => 'New',
            'assigned_to' => $user->id,
        ]);
        $count = Customer::count();
        $this->post(route('crm.leads.convert.customer', $lead->id))->assertRedirect()->assertSessionHas('success');
        $lead->refresh();
        $this->assertSame('Won', $lead->stage);
        $this->assertDatabaseHas('customers', [
            'id' => $lead->customer_id, 'name' => $lead->name,
            'email' => $lead->email, 'phone' => $lead->phone, 'assigned_to' => $user->id,
        ]);
        $this->assertStringContainsString('Travel notes', Customer::findOrFail($lead->customer_id)->notes);
        $this->post(route('crm.leads.convert.customer', $lead->id))->assertRedirect();
        $this->assertSame($count + 1, Customer::count());
        $this->assertSame(1, $lead->crmActivities()->where('subject', 'Switched to customer')->count());
    }
}
