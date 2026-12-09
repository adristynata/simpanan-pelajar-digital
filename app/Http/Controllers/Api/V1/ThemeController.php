<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ThemeController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $tenant = $request->user()->tenant;
        $theme = $tenant?->activeTheme();

        return response()->json([
            'data' => [
                'code' => $theme?->slug ?? 'default',
                'name' => $theme?->name ?? 'Default',
                'description' => $theme?->description,
                'image_url' => $theme?->imageUrl(),
                'config' => $theme?->config ?? [],
                'event_date' => $tenant?->event_date?->toDateString(),
                'starts_at' => $tenant?->themeStartsAt()?->toDateString(),
                'ends_at' => $tenant?->themeEndsAt()?->toDateString(),
            ],
        ]);
    }
}