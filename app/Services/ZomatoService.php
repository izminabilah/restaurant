<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class ZomatoService
{
    private string $baseUrl;
    private string $apiKey;

    public function __construct()
    {
        $this->baseUrl = config('services.zomato.base_url');
        $this->apiKey  = config('services.zomato.api_key');
    }

    private function request(string $endpoint, array $params = []): array
    {
        $response = Http::withHeaders([
            'user-key'     => $this->apiKey,
            'Accept'       => 'application/json',
        ])->get($this->baseUrl . $endpoint, $params);

        if ($response->failed()) {
            throw new \Exception("Zomato API error: " . $response->status());
        }

        return $response->json();
    }

    public function searchRestaurants(string $query, ?array $location = null): array
    {
        $params = ['q' => $query, 'count' => 10];

        if ($location) {
            $params['lat'] = $location['lat'];
            $params['lon'] = $location['lng'];
        }

        return $this->request('/search', $params)['restaurants'] ?? [];
    }

    public function getRestaurantsByLocation(float $lat, float $lng, int $radius = 1000): array
    {
        $data = $this->request('/search', [
            'lat'    => $lat,
            'lon'    => $lng,
            'radius' => $radius,
            'count'  => 10,
        ]);

        return array_map(fn($r) => $r['restaurant'], $data['restaurants'] ?? []);
    }

    public function getRestaurant(string $id): array
    {
        return $this->request('/restaurant', ['res_id' => $id]);
    }

    public function getReviews(string $id): array
    {
        return $this->request('/reviews', ['res_id' => $id, 'count' => 5])['user_reviews'] ?? [];
    }

    public function getMenus(string $id): array
    {
        return $this->request('/dailymenu', ['res_id' => $id])['daily_menus'] ?? [];
    }

    public function getCuisines(int $cityId = 74): array  // 74 = Jakarta
    {
        return $this->request('/cuisines', ['city_id' => $cityId])['cuisines'] ?? [];
    }
}

