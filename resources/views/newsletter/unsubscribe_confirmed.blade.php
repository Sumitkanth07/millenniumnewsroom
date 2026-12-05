@extends('frontend.layout')

@section('content')
<section class="news-shell">
    <div class="card newsletter-manage-card newsletter-manage-card--center">
        <div class="newsletter-done-icon" aria-hidden="true">&#10003;</div>
        <h1>You Have Been Unsubscribed</h1>
        <p class="newsletter-manage-desc">
            <strong>{{ $subscriber->email }}</strong> has been removed from all MILLENNIUM NEWSROOM email broadcasts.
        </p>

        <p class="muted">
            Unsubscribed by mistake? <a href="{{ route('newsletter.preferences', $subscriber->unsubscribe_token) }}" class="section-link">Re-subscribe or manage preferences</a>.
        </p>

        <div class="newsletter-manage-actions">
            <a href="{{ route('home') }}" class="btn primary">Return to Homepage</a>
        </div>
    </div>
</section>
@endsection
