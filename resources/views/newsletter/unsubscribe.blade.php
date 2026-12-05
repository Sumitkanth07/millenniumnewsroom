@extends('frontend.layout')

@section('content')
<section class="news-shell">
    <div class="card newsletter-manage-card">
        <div class="newsletter-manage-head">
            <h1>Newsletter Subscription</h1>
            <p class="muted">Manage your email updates from MILLENNIUM NEWSROOM</p>
        </div>

        @if(!empty($error))
            <div class="newsletter-alert newsletter-alert--error" role="alert">
                {{ $error }}
            </div>
        @elseif($subscriber)
            <p class="newsletter-manage-desc">
                Are you sure you want to unsubscribe <strong>{{ $subscriber->email }}</strong> from MILLENNIUM NEWSROOM email updates?
            </p>

            <form method="POST" action="{{ route('newsletter.unsubscribe.post', $subscriber->unsubscribe_token) }}" class="newsletter-manage-actions">
                @csrf
                <button type="submit" class="btn danger">Confirm Unsubscribe</button>
            </form>

            <div class="newsletter-manage-unsub">
                <a href="{{ route('newsletter.preferences', $subscriber->unsubscribe_token) }}" class="section-link">
                    Or customize your email preferences
                </a>
            </div>
        @endif
    </div>
</section>
@endsection
