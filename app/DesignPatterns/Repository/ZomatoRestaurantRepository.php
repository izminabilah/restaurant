<?php

namespace App\DesignPatterns\Repository;

use App\Contracts\RestaurantRepositoryInterface;
use App\Services\ZomatoService;

class ZomatoRestaurantRepository implements RestaurantRepositoryInterface
{
    public function __construct(private ZomatoService $zomato) {}

    public function search(string $query, ?array $location): array
    {
        return $this->zomato->searchRestaurants($query, $location);
    }

    public function getNearby(float $lat, float $lng, int $radius): array
    {
        return $this->zomato->getRestaurantsByLocation($lat, $lng, $radius);
    }

    public function getDetails(string $restaurantId): array
    {
        return $this->zomato->getRestaurant($restaurantId);
    }

    public function getMenus(string $restaurantId): array
    {
        return $this->zomato->getMenus($restaurantId);
    }

    public function getReviews(string $restaurantId): array
    {
        return $this->zomato->getReviews($restaurantId);
    }

    public function getCuisines(int $cityId): array
    {
        return $this->zomato->getCuisines($cityId);
    }
}
