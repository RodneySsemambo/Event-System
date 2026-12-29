<?php

namespace App\Http\Controllers;

use App\Models\PortfolioItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ShowcaseController extends Controller
{
    public function index()
    {
        try {
            $items = PortfolioItem::query()
                ->with(['providerProfile.category'])
                ->when(
                    Schema::hasColumn('provider_profiles', 'verification_status'),
                    fn($q) => $q->orderByDesc(
                        DB::raw("(SELECT verification_status = 'verified' FROM provider_profiles WHERE provider_profiles.id = portfolio_items.provider_profile_id) DESC")
                    )
                )
                ->latest('portfolio_items.created_at')
                ->take(12)
                ->get()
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
            Log::error('Showcase failed: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
