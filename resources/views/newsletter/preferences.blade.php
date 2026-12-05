@extends('frontend.layout')

@section('content')
<section class="news-shell">
    <div class="card newsletter-manage-card">
        <div class="newsletter-manage-head">
            <h1>Email Preferences</h1>
            <p class="muted">Subscriber: <strong>{{ $subscriber->email }}</strong></p>
        </div>

        @if(session('status'))
            <div class="newsletter-alert newsletter-alert--success" role="status">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('newsletter.preferences.update', $subscriber->unsubscribe_token) }}">
            @csrf

            <div class="newsletter-pref-option">
                <label class="newsletter-pref-label">
                    <input type="checkbox" name="notify_new_post" value="1" {{ $subscriber->notify_new_post ? 'checked' : '' }}>
                    <span>
                        <strong>New Article Notifications</strong>
                        <small>Receive instant email notifications whenever a breaking or featured article is published.</small>
                    </span>
                </label>
            </div>

            <div class="newsletter-pref-option">
                <label class="newsletter-pref-label">
                    <input type="checkbox" name="notify_weekly_digest" value="1" {{ $subscriber->notify_weekly_digest ? 'checked' : '' }}>
                    <span>
                        <strong>Weekly Monday Digest</strong>
                        <small>Receive our executive weekly briefing every Monday at 5:00 AM IST grouping top stories of the week.</small>
                    </span>
                </label>
            </div>

            <div class="newsletter-manage-actions">
                <button type="submit" class="btn primary">Save Preferences</button>
            </div>

            <div class="newsletter-manage-unsub">
                <button type="submit" name="unsubscribe_all" value="1" class="newsletter-link-danger">
                    Unsubscribe completely from all newsletters
                </button>
            </div>
        </form>
    </div>
</section>
@endsection
