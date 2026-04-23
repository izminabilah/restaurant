<?php

namespace App\Http\Controllers;

use App\Models\Favorite;
use App\Contracts\RestaurantRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class FavoriteController extends Controller
{
    public function __construct(
        private RestaurantRepositoryInterface $restaurantRepo
    ) {}

    public function index(Request $request): JsonResponse
    {
        $favorites = Favorite::where('user_id', auth()->id())
            ->when($request->search, fn($q, $v) =>
            $q->where('restaurant_name', 'ilike', "%{$v}%") // ilike = case-insensitive PostgreSQL
            )
            ->when($request->cuisine, fn($q, $v) =>
            $q->whereJsonContains('restaurant_data->cuisines', $v)
            )
            ->orderByDesc('created_at')
            ->paginate($request->per_page ?? 10);

        return response()->json([
            'status' => 'success',
            'total'  => $favorites->total(),
            'data'   => $favorites->map(fn($f) => $this->formatFavorite($f)),
            'meta'   => [
                'current_page' => $favorites->currentPage(),
                'last_page'    => $favorites->lastPage(),
                'per_page'     => $favorites->perPage(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'restaurant_id' => 'required|string',
        ]);

        $exists = Favorite::where('user_id', auth()->id())
            ->where('restaurant_id', $request->restaurant_id)
            ->exists();

        if ($exists) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Restoran sudah ada di daftar favorit.',
            ], 422);
        }

        $restaurantData = $this->restaurantRepo->getDetails($request->restaurant_id);

        if (empty($restaurantData)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Restoran tidak ditemukan.',
            ], 404);
        }

        $favorite = Favorite::create([
            'user_id'         => auth()->id(),
            'restaurant_id'   => $request->restaurant_id,
            'restaurant_name' => $restaurantData['name'] ?? 'Unknown',
            'restaurant_data' => $restaurantData,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => "Restoran \"{$favorite->restaurant_name}\" berhasil ditambahkan ke favorit.",
            'data'    => $this->formatFavorite($favorite),
        ], 201);
    }

    public function show(string $id): JsonResponse
    {
        $favorite = Favorite::where('user_id', auth()->id())
            ->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data'   => $this->formatFavorite($favorite),
        ]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'notes' => 'nullable|string|max:500',
        ]);

        $favorite = Favorite::where('user_id', auth()->id())
            ->findOrFail($id);

        $favorite->update([
            'notes' => $request->notes,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Catatan favorit berhasil diperbarui.',
            'data'    => $this->formatFavorite($favorite->fresh()),
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $favorite = Favorite::where('user_id', auth()->id())
            ->findOrFail($id);

        $name = $favorite->restaurant_name;
        $favorite->delete();

        return response()->json([
            'status'  => 'success',
            'message' => "Restoran \"{$name}\" dihapus dari favorit.",
        ]);
    }

    public function destroyByRestaurantId(string $restaurantId): JsonResponse
    {
        $favorite = Favorite::where('user_id', auth()->id())
            ->where('restaurant_id', $restaurantId)
            ->firstOrFail();

        $name = $favorite->restaurant_name;
        $favorite->delete();

        return response()->json([
            'status'  => 'success',
            'message' => "Restoran \"{$name}\" dihapus dari favorit.",
        ]);
    }

    public function check(string $restaurantId): JsonResponse
    {
        $favorite = Favorite::where('user_id', auth()->id())
            ->where('restaurant_id', $restaurantId)
            ->first();

        return response()->json([
            'status'      => 'success',
            'is_favorite' => (bool) $favorite,
            'favorite_id' => $favorite?->id,
        ]);
    }

    public function sync(string $id): JsonResponse
    {
        $favorite = Favorite::where('user_id', auth()->id())
            ->findOrFail($id);

        $freshData = $this->restaurantRepo->getDetails($favorite->restaurant_id);

        if (empty($freshData)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Tidak dapat mengambil data terbaru dari Zomato.',
            ], 502);
        }

        $favorite->update([
            'restaurant_name' => $freshData['name'] ?? $favorite->restaurant_name,
            'restaurant_data' => $freshData,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Data restoran berhasil diperbarui.',
            'data'    => $this->formatFavorite($favorite->fresh()),
        ]);
    }

    private function formatFavorite(Favorite $favorite): array
    {
        $data = $favorite->restaurant_data ?? [];

        return [
            'id'              => $favorite->id,
            'restaurant_id'   => $favorite->restaurant_id,
            'restaurant_name' => $favorite->restaurant_name,
            'notes'           => $favorite->notes ?? null,
            'saved_at'        => $favorite->created_at->toDateTimeString(),
            'restaurant'      => [
                'cuisines'             => $data['cuisines']             ?? '-',
                'average_cost_for_two' => $data['average_cost_for_two'] ?? 0,
                'currency'             => $data['currency']             ?? 'Rp',
                'thumb'                => $data['thumb']                ?? null,
                'phone_numbers'        => $data['phone_numbers']        ?? null,
                'has_online_delivery'  => $data['has_online_delivery']  ?? false,
                'location'             => [
                    'address'   => $data['location']['address']   ?? '-',
                    'city'      => $data['location']['city']      ?? '-',
                    'latitude'  => $data['location']['latitude']  ?? null,
                    'longitude' => $data['location']['longitude'] ?? null,
                ],
                'rating' => [
                    'aggregate' => $data['user_rating']['aggregate_rating'] ?? 0,
                    'text'      => $data['user_rating']['rating_text']      ?? '-',
                    'votes'     => $data['user_rating']['votes']            ?? 0,
                ],
            ],
        ];
    }
}
