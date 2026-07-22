# Eloquent Feedback

Customer feedback, reviews and testimonials for Laravel. A triage and sentiment
layer built on top of [`whilesmart/eloquent-forms`](https://github.com/whilesmartphp/eloquent-forms):
your app collects submissions through any feedback form it likes, and this
package turns the ones you care about into owner-scoped feedback with a
lifecycle you can act on.

## How it fits together

- **Forms collect, feedback interprets.** You define feedback forms with
  `eloquent-forms` (a bug report, an NPS prompt, a "leave a testimonial" box).
  A submission is raw input; a feedback record is a triageable item with a
  type, a status, a rating and a sentiment.
- **A form key maps to a feedback type.** `config('feedback.forms')` maps each
  form key to the kind of feedback its submissions become. When a mapped form
  is submitted, a listener creates a `Feedback` record owned by the form's
  owner. Unmapped submissions are ignored (a plain contact form stays a
  submission, not feedback).
- **Ownership is polymorphic.** Feedback belongs to an `owner` morph
  (a workspace, a product, a page) exactly like the rest of the WhileSmart
  packages. Access is enforced through `whilesmart/eloquent-owner-access`.

## Install

```bash
composer require whilesmart/eloquent-feedback
```

Publish the config to set up your form map:

```bash
php artisan vendor:publish --tag=feedback-config
```

```php
// config/feedback.php
'forms' => [
    'bug-report' => 'bug',
    'nps' => 'nps',
    'testimonials' => 'testimonial',
],
```

## Endpoints

Owner-scoped (behind `route_middleware`):

- `GET    /api/feedback` — triage list, filter by `type`, `status`, `sentiment`, `is_public`, `q`
- `GET    /api/feedback/summary` — totals, average rating, NPS, breakdowns
- `GET    /api/feedback/{feedback}`
- `PATCH  /api/feedback/{feedback}` — move status, set sentiment/rating, publish
- `DELETE /api/feedback/{feedback}`

Public (behind `public_middleware`):

- `GET    /api/testimonials?owner_type=&owner_id=` — feedback the owner marked public

## Sentiment

Sentiment is a seam. Out of the box nothing is inferred (`NullSentimentAnalyzer`).
Bind your own to classify feedback text as it arrives:

```php
$this->app->bind(
    \Whilesmart\Feedback\Contracts\SentimentAnalyzer::class,
    \App\Feedback\LlmSentimentAnalyzer::class,
);
```

## Events

- `FeedbackReceived` — a submission became feedback. Bridge to notifications, CRM, Slack.
- `FeedbackStatusChanged` — the lifecycle moved. Carries the previous and new status.

## Owning feedback

Add the trait to any model that should own feedback:

```php
use Whilesmart\Feedback\Traits\HasFeedback;

class Workspace extends Model
{
    use HasFeedback; // $workspace->feedback
}
```
