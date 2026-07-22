<?php

namespace Whilesmart\Feedback\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Whilesmart\Feedback\Events\FeedbackStatusChanged;
use Whilesmart\Feedback\Http\Requests\UpdateFeedbackRequest;
use Whilesmart\Feedback\Http\Resources\FeedbackResource;
use Whilesmart\Feedback\Models\Feedback;
use Whilesmart\OwnerAccess\Concerns\AuthorizesOwnerController;

class FeedbackController extends Controller
{
    use AuthorizesOwnerController;

    public function index(Request $request): JsonResponse
    {
        $query = $this->scopeAccessibleOwners(Feedback::query(), $request->user());

        if ($request->filled('owner_type') && $request->filled('owner_id')) {
            $query->where('owner_type', $request->input('owner_type'))
                ->where('owner_id', $request->input('owner_id'));
        }

        foreach (['type', 'status', 'sentiment'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->input($field));
            }
        }

        if ($request->filled('is_public')) {
            $query->where('is_public', $request->boolean('is_public'));
        }

        if ($request->filled('q')) {
            $term = '%'.strtolower($request->input('q')).'%';
            $query->where(function ($q) use ($term) {
                $q->whereRaw('lower(message) like ?', [$term])
                    ->orWhereRaw('lower(subject) like ?', [$term])
                    ->orWhereRaw('lower(name) like ?', [$term])
                    ->orWhereRaw('lower(email) like ?', [$term]);
            });
        }

        $feedback = $query->orderByDesc('created_at')
            ->paginate((int) $request->input('per_page', 25));

        return response()->json([
            'success' => true,
            'data' => FeedbackResource::collection($feedback)->response()->getData(true),
        ]);
    }

    public function show(Feedback $feedback, Request $request): JsonResponse
    {
        $this->authorizeAccessTo($feedback, $request->user());

        return response()->json([
            'success' => true,
            'data' => new FeedbackResource($feedback),
        ]);
    }

    public function update(UpdateFeedbackRequest $request, Feedback $feedback): JsonResponse
    {
        $this->authorizeAccessTo($feedback, $request->user());

        $previous = $feedback->status;
        $feedback->update($request->validated());
        $feedback->refresh();

        if ($feedback->status !== $previous) {
            FeedbackStatusChanged::dispatch($feedback, $previous, $feedback->status);
        }

        return response()->json([
            'success' => true,
            'data' => new FeedbackResource($feedback),
        ]);
    }

    public function destroy(Feedback $feedback, Request $request): JsonResponse
    {
        $this->authorizeAccessTo($feedback, $request->user());
        $feedback->delete();

        return response()->json([
            'success' => true,
            'message' => 'Feedback deleted.',
        ]);
    }

    public function summary(Request $request): JsonResponse
    {
        $base = $this->scopeAccessibleOwners(Feedback::query(), $request->user());

        if ($request->filled('owner_type') && $request->filled('owner_id')) {
            $base->where('owner_type', $request->input('owner_type'))
                ->where('owner_id', $request->input('owner_id'));
        }

        $total = (clone $base)->count();
        $averageRating = (clone $base)->whereNotNull('rating')->avg('rating');

        return response()->json([
            'success' => true,
            'data' => [
                'total' => $total,
                'average_rating' => $averageRating !== null ? round((float) $averageRating, 2) : null,
                'by_status' => $this->countBy(clone $base, 'status'),
                'by_type' => $this->countBy(clone $base, 'type'),
                'by_sentiment' => $this->countBy(clone $base, 'sentiment'),
                'nps' => $this->netPromoterScore(clone $base),
            ],
        ]);
    }

    /**
     * @return array<string, int>
     */
    private function countBy($query, string $column): array
    {
        return $query->selectRaw("$column as bucket, count(*) as aggregate")
            ->whereNotNull($column)
            ->groupBy($column)
            ->pluck('aggregate', 'bucket')
            ->map(fn ($count) => (int) $count)
            ->all();
    }

    /**
     * NPS over 1-5 ratings: promoters (5) minus detractors (1-3), as a
     * percentage of all rated feedback. Null when nothing is rated.
     */
    private function netPromoterScore($query): ?int
    {
        $rated = (clone $query)->whereNotNull('rating');
        $count = (clone $rated)->count();

        if ($count === 0) {
            return null;
        }

        $promoters = (clone $rated)->where('rating', '>=', 5)->count();
        $detractors = (clone $rated)->where('rating', '<=', 3)->count();

        return (int) round((($promoters - $detractors) / $count) * 100);
    }
}
