<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WilayahApiService
{
    private const BASE_URLS = [
        'https://www.emsifa.com/api-wilayah-indonesia/api',
        'https://emsifa.github.io/api-wilayah-indonesia/api',
        'https://www.emsifa.com/api-wilayah-indonesia/v2',
    ];

    private ?string $lastError = null;

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    /**
     * Fetch provinces list from external Wilayah Indonesia API.
     *
     * @return array<int, array{id: string, name: string, formatted_name: string}>
     */
    public function getProvinces(): array
    {
        $this->lastError = null;
        $cacheKey = 'wilayah_api_provinces';
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && $cached !== []) {
            return $cached;
        }

        $rows = $this->fetchFromEndpoints('/provinces.json');
        $formatted = $this->normalizeList($rows);

        if ($formatted !== []) {
            Cache::put($cacheKey, $formatted, now()->addHours(12));
        }

        return $formatted;
    }

    /**
     * Fetch regencies/cities list for a given province ID from external Wilayah Indonesia API.
     *
     * @return array<int, array{id: string, province_id: string, name: string, formatted_name: string}>
     */
    public function getRegencies(string $provinceId): array
    {
        $this->lastError = null;
        $cleanId = preg_replace('/[^0-9]/', '', $provinceId);
        if ($cleanId === '') {
            $this->lastError = 'ID provinsi harus berupa angka.';

            return [];
        }

        $cacheKey = "wilayah_api_regencies_{$cleanId}";
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && $cached !== []) {
            return $cached;
        }

        $rows = $this->fetchFromEndpoints("/regencies/{$cleanId}.json");
        $formatted = $this->normalizeList($rows, $cleanId);

        if ($formatted !== []) {
            Cache::put($cacheKey, $formatted, now()->addHours(12));
        }

        return $formatted;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchFromEndpoints(string $path): array
    {
        $caBundle = $this->resolveCaBundle();

        foreach (self::BASE_URLS as $baseUrl) {
            $url = $baseUrl.$path;

            try {
                $client = Http::timeout(8)->acceptJson();
                if ($caBundle !== null) {
                    $client = $client->withOptions(['verify' => $caBundle]);
                }

                $response = $client->get($url);

                if (! $response->successful()) {
                    $this->lastError = "HTTP {$response->status()} dari {$url}";
                    Log::warning('WilayahApiService non-2xx response', [
                        'url' => $url,
                        'status' => $response->status(),
                    ]);

                    continue;
                }

                $json = $response->json();
                if (! is_array($json)) {
                    $this->lastError = "Format JSON tidak valid dari {$url}";

                    continue;
                }

                $rows = isset($json['data']) && is_array($json['data']) ? $json['data'] : $json;
                if ($rows !== []) {
                    return $rows;
                }
            } catch (ConnectionException|\Throwable $e) {
                $this->lastError = $e->getMessage();
                Log::warning('WilayahApiService request failed', [
                    'url' => $url,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [];
    }

    private function resolveCaBundle(): ?string
    {
        $candidates = [
            ini_get('curl.cainfo') ?: null,
            ini_get('openssl.cafile') ?: null,
            'D:/App/laragon/etc/ssl/cacert.pem',
            'C:/laragon/etc/ssl/cacert.pem',
            base_path('cacert.pem'),
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && $candidate !== '' && is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, string>>
     */
    private function normalizeList(array $rows, ?string $provinceId = null): array
    {
        $result = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $id = (string) ($row['id'] ?? '');
            $name = trim((string) ($row['name'] ?? ''));

            if ($id === '' || $name === '') {
                continue;
            }

            $item = [
                'id' => $id,
                'name' => $name,
                'formatted_name' => $this->formatNamaWilayah($name),
            ];

            if ($provinceId !== null) {
                $item['province_id'] = (string) ($row['province_id'] ?? $provinceId);
            }

            $result[] = $item;
        }

        return $result;
    }

    private function formatNamaWilayah(string $name): string
    {
        $title = mb_convert_case(mb_strtolower($name, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');

        return str_replace(['Dki ', 'Di '], ['DKI ', 'DI '], $title);
    }
}
