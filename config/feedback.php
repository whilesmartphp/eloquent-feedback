<?php

use Whilesmart\Feedback\Models\Feedback;

return [
    'register_routes' => env('FEEDBACK_REGISTER_ROUTES', true),
    'route_prefix' => env('FEEDBACK_ROUTE_PREFIX', 'api'),

    // Middleware for the owner-scoped triage endpoints (list, show, update, summary).
    'route_middleware' => ['api', 'auth:sanctum'],

    // Middleware for the public testimonials endpoint. No auth: it only ever
    // returns feedback explicitly marked public for a given owner.
    'public_middleware' => ['api'],

    'feedback_table' => env('FEEDBACK_TABLE', 'feedback'),

    // Swap the model for a host subclass.
    'models' => [
        'feedback' => Feedback::class,
    ],

    // Maps an eloquent-forms form key to the kind of feedback its submissions
    // become, e.g. ['bug-report' => 'bug', 'nps' => 'nps', 'wall' => 'testimonial'].
    // A submission whose form key is not listed here is ignored unless
    // capture_unmapped is on.
    'forms' => [
        //
    ],

    'capture_unmapped' => env('FEEDBACK_CAPTURE_UNMAPPED', false),
    'default_type' => 'general',

    // Skip a submission whose form has no owner rather than storing ownerless
    // feedback that no workspace can triage.
    'require_owner' => true,

    // Payload key a numeric rating (1-5) is read from.
    'rating_field' => 'rating',
];
