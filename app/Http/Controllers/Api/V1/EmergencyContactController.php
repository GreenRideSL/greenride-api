<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\EmergencyContactResource;
use App\Models\EmergencyContact;
use Illuminate\Http\JsonResponse;

class EmergencyContactController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => EmergencyContactResource::collection(EmergencyContact::where('is_active', true)->whereNotNull('verified_at')->orderBy('sort_order')->get())]);
    }
}
