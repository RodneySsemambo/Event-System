<?php

namespace App\Http\Controllers;

use App\Models\PortfolioItem;
use Illuminate\Support\Facades\Log;

class ShowcaseController extends Controller
{
    public function index()
    {
        try {
            $items = PortfolioItem::query()
                ->with(['providerProfile.category'])
                ->latest('created_at')
                ->take(12)
                ->get()
                ->sortByDesc(fn($item) => $item->providerProfile?->verification_status === 'verified' ? 1 : 0)
                ->values()
                ->map(function ($item) {
                    $profile = $item->providerProfile;
                    if (!$profile) return null;

                    return [
                        'id'         => $item->id,
                        'image_path' => $item->image_path,
                        'media_type' => $item->media_type ?? 'image',
                        'caption'    => $item->caption,
                        'provider'   => [
                            'id'            => $profile->id,
                            'business_name' => $profile->business_name ?? 'Provider',
                            'location'      => $profile->location ?? 'Uganda',
                            'category'      => $profile->category?->name ?? 'Service',
                        ],
                    ];
                })
                ->filter()
                ->values();

            return response()->json($items);
        } catch (\Throwable $e) {
            Log::error('Showcase failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
