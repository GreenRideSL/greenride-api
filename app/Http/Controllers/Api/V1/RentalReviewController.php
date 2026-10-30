<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\RentalReviewResource;
use App\Models\RentalBike;
use App\Models\RentalReview;
use App\Models\RentalShop;
use App\Models\Reservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RentalReviewController extends Controller
{
    public function bike(Request $request, RentalBike $bike): JsonResponse
    {
        return $this->handle($request, $bike, 'bike_id');
    }

    public function shop(Request $request, RentalShop $shop): JsonResponse
    {
        return $this->handle($request, $shop, 'shop_id');
    }

    private function handle(Request $request, RentalBike|RentalShop $target, string $column): JsonResponse
    {
        $shop = $target instanceof RentalShop ? $target : $target->shop;
        $completed = Reservation::where('user_id', $request->user()->id)->where('status', 'completed')
            ->whereNotNull('completed_at')->where('completed_at', '<=', now())
            ->when($column === 'bike_id', fn ($q) => $q->where('bike_id', $target->id),
                fn ($q) => $q->whereHas('bike', fn ($bike) => $bike->where('shop_id', $target->id)))
            ->latest('completed_at')->first();
        $canReview = $completed !== null && $shop->owner_id !== $request->user()->id;
        $query = RentalReview::where($column, $target->id);

        if ($request->isMethod('GET')) {
            abort_unless(($target->is_active && $shop->is_active && $shop->is_published)
                || $request->user()->can('update', $target) || $completed, 404);
            $page = (clone $query)->with('user:id,name,avatar_path')->latest('id')->paginate(10);
            $own = (clone $query)->with('user:id,name,avatar_path')->where('user_id', $request->user()->id)->first();

            return response()->json(['success' => true, 'data' => RentalReviewResource::collection($page->items()),
                'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
                'summary' => ['rating_average' => $target->rating_average, 'rating_count' => $target->rating_count],
                'can_review' => $canReview, 'my_review' => $own ? new RentalReviewResource($own) : null]);
        }

        $data = [];
        if ($request->isMethod('PUT')) {
            abort_unless($canReview, 403, 'You can review only after completing a rental from this shop.');
            $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5'],
                'comment' => ['nullable', 'string', 'max:1000']]);
            $data['comment'] = trim($data['comment'] ?? '') ?: null;
        }

        DB::transaction(function () use ($request, $target, $column, $query, $completed, $data): void {
            // Serialize changes to the rated item and its cached aggregate.
            $locked = $target->newQuery()->whereKey($target->id)->lockForUpdate()->firstOrFail();
            if ($request->isMethod('DELETE')) {
                abort_unless((clone $query)->where('user_id', $request->user()->id)->delete(), 404);
            } else {
                RentalReview::updateOrCreate(['user_id' => $request->user()->id, $column => $target->id],
                    $data + ['reservation_id' => $completed->id]);
            }
            $stats = (clone $query)->selectRaw('COUNT(*) as total, AVG(rating) as average')->first();
            $locked->update(['rating_count' => (int) $stats->total,
                'rating_average' => $stats->average === null ? null : round((float) $stats->average, 2)]);
        }, 3);

        return response()->json(['success' => true]);
    }
}
