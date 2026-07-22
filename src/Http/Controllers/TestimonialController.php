<?php

namespace Whilesmart\Feedback\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Whilesmart\Feedback\Http\Resources\FeedbackResource;
use Whilesmart\Feedback\Models\Feedback;

class TestimonialController extends Controller
{
    /**
     * Public wall of feedback an owner has chosen to publish. Scoped to an
     * explicit owner so it never leaks one tenant's testimonials to another.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'owner_type' => ['required', 'string'],
            'owner_id' => ['required'],
        ]);

        $query = Feedback::query()
            ->where('owner_type', $validated['owner_type'])
            ->where('owner_id', $validated['owner_id'])
            ->where('is_public', true);

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('min_rating')) {
            $query->where('rating', '>=', (int) $request->input('min_rating'));
        }

        $testimonials = $query->orderByDesc('created_at')
            ->paginate((int) $request->input('per_page', 25));

        return response()->json([
            'success' => true,
            'data' => FeedbackResource::collection($testimonials)->response()->getData(true),
        ]);
    }
}
