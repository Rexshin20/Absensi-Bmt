<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ReverseGeocoder
{
    /**
     * Ubah koordinat GPS menjadi nama tempat yang mudah dibaca,
     * misalnya "Sukolilo, Kec. Sukolilo, Kabupaten Tuban".
     */
    public function placeName(float $latitude, float $longitude): ?string
    {
        $key = sprintf('reverse-geocode:%.5f,%.5f', $latitude, $longitude);

        return Cache::remember($key, now()->addDays(30), function () use ($latitude, $longitude) {
            try {
                $response = Http::withHeaders([
                    'User-Agent' => 'AbsensiBMT/1.0 (+https://absensi.bmtcindebarokah.web.id)',
                    'Accept-Language' => 'id',
                ])->timeout(5)->get('https://nominatim.openstreetmap.org/reverse', [
                    'format' => 'jsonv2',
                    'lat' => $latitude,
                    'lon' => $longitude,
                    'zoom' => 18,
                    'addressdetails' => 1,
                    'accept-language' => 'id',
                ]);

                if (! $response->ok()) {
                    return null;
                }

                $address = $response->json('address');

                return is_array($address) ? $this->format($address) : null;
            } catch (\Throwable $exception) {
                Log::warning('Gagal reverse geocode lokasi absen.', [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'error' => $exception->getMessage(),
                ]);

                return null;
            }
        });
    }

    private function format(array $address): ?string
    {
        $primary = $address['village']
            ?? $address['suburb']
            ?? $address['hamlet']
            ?? $address['neighbourhood']
            ?? $address['town']
            ?? $address['city']
            ?? null;

        $district = $address['city_district']
            ?? $address['district']
            ?? $address['municipality']
            ?? null;

        $county = $address['county'] ?? null;

        $parts = [];

        if (is_string($primary) && trim($primary) !== '') {
            $parts[] = trim($primary);
        }

        if (is_string($district) && trim($district) !== '' && $district !== $primary) {
            $parts[] = 'Kec. ' . trim($district);
        }

        if (is_string($county) && trim($county) !== '' && $county !== $district) {
            $county = trim($county);
            $parts[] = str_starts_with(mb_strtolower($county), 'kabupaten')
                ? $county
                : 'Kab. ' . $county;
        }

        if ($parts !== []) {
            return implode(', ', $parts);
        }

        $display = $address['display_name'] ?? null;

        return is_string($display) && trim($display) !== '' ? trim($display) : null;
    }
}
