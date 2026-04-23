<?php

namespace App\Contracts;

interface RestaurantRepositoryInterface
{
    public function search(string $query, ?array $location): array;
    public function getNearby(float $lat, float $lng, int $radius): array;
    public function getDetails(string $restaurantId): array;
    public function getMenus(string $restaurantId): array;
    public function getReviews(string $restaurantId): array;
    public function getCuisines(int $cityId): array;
}
