<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class ApiLog extends Model
{
    protected $table = 'api_logs';

    protected $fillable = [
        'method',
        'url',
        'ip_address',
        'headers',
        'request_body',
        'response_body',
        'status_code',
        'user_agent',
        'user_id',
        'response_time',
    ];

    protected $casts = [
        'headers'       => 'array',
        'request_body'  => 'array',
        'response_body' => 'array',
        'status_code'   => 'integer',
        'response_time' => 'float',
        'created_at'    => 'datetime',
        'updated_at'    => 'datetime',
    ];


    public $timestamps = true;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeMethod(Builder $query, string $method): Builder
    {
        return $query->where('method', strtoupper($method));
    }

    public function scopeStatusCode(Builder $query, int $code): Builder
    {
        return $query->where('status_code', $code);
    }

    public function scopeClientErrors(Builder $query): Builder
    {
        return $query->whereBetween('status_code', [400, 499]);
    }

    public function scopeServerErrors(Builder $query): Builder
    {
        return $query->whereBetween('status_code', [500, 599]);
    }

    public function scopeSuccessful(Builder $query): Builder
    {
        return $query->whereBetween('status_code', [200, 299]);
    }

    public function scopeFromIp(Builder $query, string $ip): Builder
    {
        return $query->where('ip_address', $ip);
    }

    public function scopeByUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('created_at', today());
    }

    public function scopeDateRange(Builder $query, string $from, string $to): Builder
    {
        return $query->whereBetween('created_at', [$from, $to]);
    }

    public function scopeSlow(Builder $query, int $thresholdMs = 1000): Builder
    {
        return $query->where('response_time', '>', $thresholdMs);
    }

    public function getStatusLabelAttribute(): string
    {
        return match (true) {
            $this->status_code >= 500 => '5xx Server Error',
            $this->status_code >= 400 => '4xx Client Error',
            $this->status_code >= 300 => '3xx Redirect',
            $this->status_code >= 200 => '2xx Success',
            default                   => 'Unknown',
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match (true) {
            $this->status_code >= 500 => 'red',
            $this->status_code >= 400 => 'yellow',
            $this->status_code >= 300 => 'blue',
            $this->status_code >= 200 => 'green',
            default                   => 'gray',
        };
    }

    public function getIsSlowAttribute(): bool
    {
        return $this->response_time > 1000;
    }

    public function getResponseTimeLabelAttribute(): string
    {
        if ($this->response_time < 1000) {
            return round($this->response_time, 1) . ' ms';
        }
        return round($this->response_time / 1000, 2) . ' s';
    }

    public function getPathAttribute(): string
    {
        return parse_url($this->url, PHP_URL_PATH) ?? $this->url;
    }

    public function getContentTypeAttribute(): ?string
    {
        return $this->headers['content-type'][0]
            ?? $this->headers['Content-Type'][0]
            ?? null;
    }

    public function isError(): bool
    {
        return $this->status_code >= 400;
    }

    public function isServerError(): bool
    {
        return $this->status_code >= 500;
    }

    public function isSuccess(): bool
    {
        return $this->status_code >= 200 && $this->status_code < 300;
    }
}
