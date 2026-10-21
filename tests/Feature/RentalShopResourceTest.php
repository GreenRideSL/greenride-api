<?php

namespace Tests\Feature;

use App\Http\Resources\RentalShopResource;
use App\Models\RentalBike;
use App\Models\RentalShop;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Tests\TestCase;

class RentalShopResourceTest extends TestCase
{
    public function test_empty_fleet_totals_serialize_as_an_object(): void
    {
        $totals = $this->fleetTotals([]);

        $this->assertInstanceOf(\stdClass::class, $totals);
        $this->assertSame([], (array) $totals);
    }

    public function test_fleet_totals_sum_available_active_stock_by_type(): void
    {
        $totals = $this->fleetTotals([
            new RentalBike(['type' => 'Electric', 'stock_quantity' => 3, 'is_active' => true, 'is_available' => true]),
            new RentalBike(['type' => 'Electric', 'stock_quantity' => 2, 'is_active' => true, 'is_available' => true]),
            new RentalBike(['type' => 'Road', 'stock_quantity' => 4, 'is_active' => true, 'is_available' => true]),
            new RentalBike(['type' => 'Road', 'stock_quantity' => 9, 'is_active' => true, 'is_available' => false]),
            new RentalBike(['type' => 'Mountain', 'stock_quantity' => 7, 'is_active' => false, 'is_available' => true]),
        ]);

        $this->assertInstanceOf(\stdClass::class, $totals);
        $this->assertSame(['Electric' => 5, 'Road' => 4], (array) $totals);
    }

    private function fleetTotals(array $bikes): mixed
    {
        $shop = new RentalShop(['timezone' => 'UTC']);
        $shop->setRelation('bikes', new Collection($bikes));
        $resource = new RentalShopResource($shop);
        $response = $resource->response(Request::create('/'))->getContent();

        return json_decode($response)->data->fleet_totals;
    }
}
