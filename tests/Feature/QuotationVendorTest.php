<?php

namespace Tests\Feature;

use App\Http\Requests\Dmc\SaveWorkflowRequest;
use App\Models\Supplier;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class QuotationVendorTest extends TestCase
{
    public function test_vendors_must_match_each_lines_service_and_remain_optional(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type');
            $table->timestamps();
        });
        foreach (Supplier::SERVICE_TYPES as $service => $type) {
            $supplier = Supplier::create(['name' => $type.' vendor', 'type' => $type]);
            foreach ([$service => true, 'invalid' => false] as $selected => $expected) {
                $request = SaveWorkflowRequest::create('/', 'POST', ['items' => [3 => ['service_type' => $selected, 'supplier_id' => $supplier->id]]]);
                $route = new Route('POST', '/', []);
                $route->defaults('module', 'quotations');
                $route->bind($request);
                $request->setRouteResolver(fn () => $route);
                $rules = $request->rules()['items.*.supplier_id'];
                $this->assertSame($expected, Validator::make($request->all(), ['items.*.supplier_id' => $rules])->passes());
                $this->assertTrue(Validator::make(['items' => [['supplier_id' => null]]], ['items.*.supplier_id' => $rules])->passes());
            }
        }
    }

    public function test_rendered_line_only_includes_matching_vendors(): void
    {
        $suppliers = collect([
            new Supplier(['name' => 'Hotel vendor', 'type' => 'Hotel']),
            new Supplier(['name' => 'Transport vendor', 'type' => 'Transport']),
        ]);
        $html = view('backend.dmc.quotation-line', ['index' => 0, 'line' => ['service_type' => 'transport'], 'suppliers' => $suppliers])->render();
        $this->assertStringContainsString('Transport vendor', $html);
        $this->assertStringNotContainsString('Hotel vendor', $html);
    }
}
