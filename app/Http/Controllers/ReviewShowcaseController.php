<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Support\Facades\Log;

class ReviewShowcaseController extends Controller
{
    public function index()
    {
        try {
            $reviews = Review::query()
                ->where('rating', '>=', 4)
                ->with([
                    'clientProfile.user:id,name',
                    'providerProfile:id,business_name,category_id',
                    'providerProfile.category:id,name',
                ])
                ->latest()
                ->take(6)
                ->get()
                ->map(fn($r) => [
                    'id'       => $r->id,
                    'rating'   => (int) $r->rating,
                    'comment'  => $r->comment ?? '',
                    'client'   => $r->clientProfile?->user?->name ?? 'Anonymous',
                    'provider' => [
                        'id'            => $r->providerProfile?->id,
                        'business_name' => $r->providerProfile?->business_name ?? 'Provider',
                        'category'      => $r->providerProfile?->category?->name ?? 'Service',
                    ],
                ])
                ->filter(fn($r) => !empty($r['provider']['id']));

            return response()->json($reviews->values());
        } catch (\Throwable $e) {
            Log::error('Review showcase failed: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
