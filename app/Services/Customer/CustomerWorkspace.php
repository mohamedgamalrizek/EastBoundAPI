<?php

namespace App\Services\Customer;

use App\Models\Customer;
use App\Models\Dmc;
use App\Models\Lead;
use Illuminate\Support\Facades\Route;

/** Customer-scoped entry points; mutations remain in their existing workflows. */
class CustomerWorkspace
{
    public function sections(Customer $customer): array
    {
        $sections = [];
        $add = function ($key, $title, $permission, $query, $prefix, $create = true) use (&$sections) {
            if (! hasPermission($permission.'_read')) return;
            $sections[$key] = compact('title', 'permission', 'query', 'prefix', 'create');
        };
        $add('leads', 'Leads & trip requests', 'lead', Lead::where('customer_id', $customer->id), 'crm.leads', false);
        $add('contacts', 'Contacts', 'crm', Dmc\Contact::where('customer_id', $customer->id), 'dmc.contacts');
        $add('opportunities', 'Opportunities', 'opportunity', Dmc\Opportunity::where('customer_id', $customer->id), 'dmc.opportunities');
        $opportunities = Dmc\Opportunity::where('customer_id', $customer->id)->select('id');
        $quotations = Dmc\Quotation::whereIn('opportunity_id', $opportunities)->select('id');
        $add('quotations', 'Quotations', 'dmc_sales', Dmc\Quotation::whereIn('opportunity_id', $opportunities), 'dmc.quotations');
        $add('sales-orders', 'Sales orders', 'dmc_sales', Dmc\SalesOrder::whereIn('quotation_id', $quotations), 'dmc.sales-orders', false);
        $trips = Dmc\Trip::where('customer_id', $customer->id)->select('id');
        $add('trips', 'Trips & operations', 'dmc_operations', Dmc\Trip::where('customer_id', $customer->id), 'dmc.trips', false);
        $add('trip-items', 'Daily services', 'dmc_operations', Dmc\TripItem::whereIn('trip_id', $trips), 'dmc.trip-items', false);
        $requests = Dmc\PurchaseRequest::whereIn('trip_id', $trips)->select('id');
        $add('purchase-requests', 'Purchase requests', 'dmc_procurement', Dmc\PurchaseRequest::whereIn('trip_id', $trips), 'dmc.purchase-requests', false);
        $add('rfqs', 'Vendor quotations', 'dmc_procurement', Dmc\Rfq::whereIn('purchase_request_id', $requests), 'dmc.rfqs', false);
        $add('vendor-orders', 'Vendor orders', 'dmc_procurement', Dmc\VendorOrder::whereIn('purchase_request_id', $requests), 'dmc.vendor-orders', false);
        $orders = Dmc\VendorOrder::whereIn('trip_id', $trips)->select('id');
        $bills = Dmc\VendorBill::whereIn('vendor_order_id', $orders)->select('id');
        $add('vendor-bills', 'Vendor bills', 'accounting', Dmc\VendorBill::whereIn('vendor_order_id', $orders), 'dmc.vendor-bills', false);
        $add('vendor-payments', 'Vendor payments', 'accounting', Dmc\VendorPayment::whereIn('vendor_bill_id', $bills), 'dmc.vendor-payments', false);
        foreach ([
            'bookings' => ['Package bookings', 'booking', 'booking'],
            'flightBookings' => ['Flights', 'flight', 'flight'],
            'hotelBookings' => ['Hotels', 'hotel', 'hotel.booking'],
            'transportBookings' => ['Transport', 'transport', 'transport'],
            'visaApplications' => ['Visas', 'visa', 'visa.application'],
            'insurances' => ['Insurance', 'insurance', 'insurance'],
            'studentServices' => ['Student services', 'student_service', 'student-service'],
            'medicalTours' => ['Medical tours', 'medical_tour', 'medical-tour'],
            'corporateTravels' => ['Corporate travel', 'corporate_travel', 'corporate-travel'],
            'hajjPilgrims' => ['Hajj & Umrah', 'hajj', 'hajj'],
            'supportTickets' => ['Support tickets', 'support', 'support'],
            'invoices' => ['Invoices', 'accounting', 'acc.invoice'],
            'receipts' => ['Receipts & payments', 'accounting', 'acc.receipt'],
            'crmActivities' => ['Follow-ups', 'crm', 'crm.activity'],
        ] as $relation => [$title, $permission, $prefix]) {
            $add($relation, $title, $permission, $customer->$relation(), $prefix);
        }
        return $sections;
    }

    public function actionUrl(array $section, string $action, $id = null): ?string
    {
        $route = $section['prefix'].'.'.$action;
        return Route::has($route) ? route($route, $id === null ? [] : [$id]) : null;
    }
}
