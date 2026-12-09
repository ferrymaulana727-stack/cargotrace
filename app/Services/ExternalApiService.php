<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExternalApiService
{
    /**
     * Get live weather data for coordinates using Open-Meteo API.
     * No API key required, highly reliable, handles timeouts and connection errors.
     *
     * Note per PPT Slide 9: Weather data is displayed as operational contextual information
     * and NOT claimed as a causal proof of delay prediction.
     */
    public function getWeather(float $latitude, float $longitude): array
    {
        try {
            $response = Http::timeout(4)
                ->retry(2, 200)
                ->get('https://api.open-meteo.com/v1/forecast', [
                    'latitude'      => $latitude,
                    'longitude'     => $longitude,
                    'current'       => 'temperature_2m,relative_humidity_2m,wind_speed_10m,weather_code',
                    'timezone'      => 'auto',
                ]);

            if ($response->successful()) {
                $data = $response->json();
                $current = $data['current'] ?? [];

                if (!isset($current['weather_code'], $current['temperature_2m'])) {
                    return ['available' => false, 'message' => 'Live weather data is incomplete.'];
                }

                $weatherCode = $current['weather_code'];
                $description = $this->interpretWeatherCode($weatherCode);

                return [
                    'available'   => true,
                    'temperature' => $current['temperature_2m'] ?? null,
                    'unit'        => $data['current_units']['temperature_2m'] ?? '°C',
                    'humidity'    => $current['relative_humidity_2m'] ?? null,
                    'wind_speed'  => $current['wind_speed_10m'] ?? null,
                    'wind_unit'   => $data['current_units']['wind_speed_10m'] ?? 'km/h',
                    'condition'   => $description,
                    'weather_code'=> $weatherCode,
                    'source'      => 'Open-Meteo Forecast API',
                ];
            }
        } catch (Throwable $e) {
            Log::warning("External weather API unavailable: {$e->getMessage()}");
        }

        return [
            'available' => false,
            'message'   => 'Live weather data currently unavailable (offline fallback active).',
            'source'    => 'Open-Meteo Forecast API',
        ];
    }

    /**
     * Geocode a place name into latitude/longitude using Nominatim OpenStreetMap.
     */
    public function geocode(string $query): array
    {
        try {
            $response = Http::timeout(4)
                ->withHeaders([
                    'User-Agent' => 'CargoTrace-Platform/1.0 (academic-project@cargotrace.test)',
                ])
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q'      => $query,
                    'format' => 'json',
                    'limit'  => 1,
                ]);

            if ($response->successful() && !empty($response->json())) {
                $first = $response->json()[0];
                return [
                    'available'    => true,
                    'display_name' => $first['display_name'] ?? $query,
                    'latitude'     => (float) $first['lat'],
                    'longitude'    => (float) $first['lon'],
                    'source'       => 'Nominatim OpenStreetMap',
                ];
            }
        } catch (Throwable $e) {
            Log::warning("External geocoding API unavailable: {$e->getMessage()}");
        }

        return [
            'available' => false,
            'message'   => 'Geocoding service currently unavailable.',
            'source'    => 'Nominatim OpenStreetMap',
        ];
    }

    /**
     * Convert WMO weather codes to human-readable English condition.
     */
    private function interpretWeatherCode(int $code): string
    {
        return match (true) {
            $code === 0       => 'Clear sky',
            in_array($code, [1, 2, 3]) => 'Partly cloudy',
            in_array($code, [45, 48])  => 'Foggy / Low visibility',
            in_array($code, [51, 53, 55]) => 'Drizzle',
            in_array($code, [61, 63, 65]) => 'Rain',
            in_array($code, [71, 73, 75]) => 'Snowfall',
            in_array($code, [80, 81, 82]) => 'Rain showers',
            in_array($code, [95, 96, 99]) => 'Thunderstorm',
            default           => 'Fair conditions',
        };
    }
}
