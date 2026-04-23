<?php

namespace App\Http\Controllers;

use App\Contracts\RestaurantRepositoryInterface;
use App\Models\Favorite;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class RestaurantController extends Controller
{
    public function __construct(
        private RestaurantRepositoryInterface $restaurantRepo
    ) {}

    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'q'   => 'required|string|min:2|max:100',
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
        ]);

        $location = null;
        if ($request->filled('lat') && $request->filled('lng')) {
            $location = [
                'lat' => (float) $request->lat,
                'lng' => (float) $request->lng,
            ];
        }

        try {
            $results = $this->restaurantRepo->search($request->q, $location);
        } catch (Throwable $e) {
            Log::error('Restaurant search failed', [
                'query'    => $request->q,
                'location' => $location,
                'error'    => $e->getMessage(),
                'file'     => $e->getFile() . ':' . $e->getLine(),
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal mengambil data restoran dari provider.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
                'data'    => [],
            ], 502);
        }

        if (empty($results)) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Tidak ada restoran ditemukan.',
                'data'    => [],
            ]);
        }

        $restaurants = array_map(fn($r) => $this->formatRestaurant($r['restaurant'] ?? $r), $results);

        return response()->json([
            'status' => 'success',
            'total'  => count($restaurants),
            'query'  => $request->q,
            'data'   => $restaurants,
        ]);

    }

    public function nearby(Request $request): JsonResponse
    {
        $request->validate([
            'lat'    => 'required|numeric|between:-90,90',
            'lng'    => 'required|numeric|between:-180,180',
            'radius' => 'nullable|integer|min:100|max:10000',
        ]);

        $results = $this->restaurantRepo->getNearby(
            lat: (float) $request->lat,
            lng: (float) $request->lng,
            radius: (int) ($request->radius ?? 1000)
        );

        $restaurants = array_map(fn($r) => $this->formatRestaurant($r), $results);

        return response()->json([
            'status'     => 'success',
            'total'      => count($restaurants),
            'location'   => ['lat' => $request->lat, 'lng' => $request->lng],
            'radius_m'   => $request->radius ?? 1000,
            'data'       => $restaurants,
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $data = $this->restaurantRepo->getDetails($id);

        if (empty($data)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Restoran tidak ditemukan.',
            ], 404);
        }

        $isFavorite = false;
        if (auth()->check()) {
            $isFavorite = Favorite::where('user_id', auth()->id())
                ->where('restaurant_id', $id)
                ->exists();
        }

        return response()->json([
            'status' => 'success',
            'data'   => array_merge(
                $this->formatRestaurant($data),
                ['is_favorite' => $isFavorite]
            ),
        ]);
    }

    /**
     * Get restaurant menu
     * GET /api/restaurants/{id}/menu
     */
    public function menu(string $id): JsonResponse
    {
        $menus = $this->restaurantRepo->getMenus($id);

        if (empty($menus)) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Menu tidak tersedia untuk restoran ini.',
                'data'    => [],
            ]);
        }

        $formatted = [];
        foreach ($menus as $menuGroup) {
            $menu = $menuGroup['daily_menu'] ?? $menuGroup;

            $dishes = array_map(fn($d) => [
                'id'    => $d['dish']['id']    ?? null,
                'name'  => $d['dish']['name']  ?? '-',
                'price' => $d['dish']['price'] ?? '-',
            ], $menu['dishes'] ?? []);

            $formatted[] = [
                'menu_id'   => $menu['id']   ?? null,
                'menu_name' => $menu['name'] ?? 'Menu Utama',
                'start_date'=> $menu['start_date'] ?? null,
                'end_date'  => $menu['end_date']   ?? null,
                'dishes'    => $dishes,
            ];
        }

        return response()->json([
            'status'        => 'success',
            'restaurant_id' => $id,
            'total_menus'   => count($formatted),
            'data'          => $formatted,
        ]);
    }

    /**
     * Get restaurant reviews
     * GET /api/restaurants/{id}/reviews?count=5&start=0
     */
    public function reviews(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'count' => 'nullable|integer|min:1|max:20',
            'start' => 'nullable|integer|min:0',
        ]);

        $reviews = $this->restaurantRepo->getReviews($id);

        if (empty($reviews)) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Belum ada review untuk restoran ini.',
                'data'    => [],
            ]);
        }

        $formatted = array_map(fn($r) => [
            'id'          => $r['review']['id']          ?? null,
            'rating'      => $r['review']['rating']      ?? 0,
            'review_text' => $r['review']['review_text'] ?? '',
            'timestamp'   => $r['review']['timestamp']   ?? null,
            'likes'       => $r['review']['likes']       ?? 0,
            'user'        => [
                'name'        => $r['review']['user']['name']         ?? 'Anonymous',
                'profile_url' => $r['review']['user']['profile_url']  ?? null,
                'foodie_level'=> $r['review']['user']['foodie_level'] ?? null,
            ],
        ], $reviews);

        $avgRating = count($formatted) > 0
            ? round(array_sum(array_column($formatted, 'rating')) / count($formatted), 1)
            : 0;

        return response()->json([
            'status'         => 'success',
            'restaurant_id'  => $id,
            'total_reviews'  => count($formatted),
            'average_rating' => $avgRating,
            'data'           => $formatted,
        ]);
    }

    /**
     * Get list of cuisines (for filter/discovery)
     * GET /api/cuisines?city_id=74
     */
    public function cuisines(Request $request): JsonResponse
    {
        $request->validate([
            'city_id' => 'nullable|integer',
        ]);

        $cityId  = (int) ($request->city_id ?? 74);
        $cuisines = $this->restaurantRepo->getCuisines($cityId);

        $formatted = array_map(fn($c) => [
            'id'   => $c['cuisine']['cuisine_id']   ?? null,
            'name' => $c['cuisine']['cuisine_name'] ?? '-',
        ], $cuisines);

        return response()->json([
            'status'  => 'success',
            'city_id' => $cityId,
            'total'   => count($formatted),
            'data'    => $formatted,
        ]);
    }

    /**
     * Format raw Zomato restaurant data ke struktur yang bersih
     */
    private function formatRestaurant(array $r): array
    {
        return [
            'id'                    => $r['id']       ?? null,
            'name'                  => $r['name']     ?? '-',
            'url'                   => $r['url']      ?? null,
            'cuisines'              => $r['cuisines'] ?? '-',
            'average_cost_for_two'  => $r['average_cost_for_two'] ?? 0,
            'currency'              => $r['currency'] ?? 'Rp',
            'thumb'                 => $r['thumb']    ?? null,
            'featured_image'        => $r['featured_image'] ?? null,
            'phone_numbers'         => $r['phone_numbers']  ?? null,
            'has_online_delivery'   => $r['has_online_delivery']  ?? false,
            'has_table_booking'     => $r['has_table_booking']    ?? false,
            'is_delivering_now'     => $r['is_delivering_now']    ?? false,
            'location'              => [
                'address'   => $r['location']['address']   ?? '-',
                'city'      => $r['location']['city']      ?? '-',
                'latitude'  => $r['location']['latitude']  ?? null,
                'longitude' => $r['location']['longitude'] ?? null,
                'zipcode'   => $r['location']['zipcode']   ?? null,
            ],
            'rating'                => [
                'aggregate'  => $r['user_rating']['aggregate_rating'] ?? 0,
                'text'       => $r['user_rating']['rating_text']      ?? '-',
                'color'      => $r['user_rating']['rating_color']     ?? null,
                'votes'      => $r['user_rating']['votes']            ?? 0,
            ],
            'offers'   => $r['offers']   ?? [],
            'timings'  => $r['timings']  ?? null,
        ];
    }
}
