<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\RentalBike;
use App\Models\RentalShop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FavoriteController extends Controller
{
    public function bikePut(Request $r, RentalBike $bike): JsonResponse
    {
        DB::table('favorite_bikes')->insertOrIgnore(['user_id' => $r->user()->id, 'bike_id' => $bike->id]);

        return response()->json(['success' => true]);
    }

    public function bikeDelete(Request $r, RentalBike $bike): JsonResponse
    {
        DB::table('favorite_bikes')->where(['user_id' => $r->user()->id, 'bike_id' => $bike->id])->delete();

        return response()->noContent();
    }

    public function shopPut(Request $r, RentalShop $shop): JsonResponse
    {
        DB::table('favorite_shops')->insertOrIgnore(['user_id' => $r->user()->id, 'shop_id' => $shop->id]);

        return response()->json(['success' => true]);
    }

    public function shopDelete(Request $r, RentalShop $shop): JsonResponse
    {
        DB::table('favorite_shops')->where(['user_id' => $r->user()->id, 'shop_id' => $shop->id])->delete();

        return response()->noContent();
    }
}
