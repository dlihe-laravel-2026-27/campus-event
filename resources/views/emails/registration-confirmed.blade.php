{{-- Emails don't use our layout: mail programs ignore Bootstrap from a CDN, so this is plain HTML. --}}
<!DOCTYPE html>
<html lang="en">
<body>
    <p>Hi {{ $user->name }},</p>

    <p>You are registered for <strong>{{ $event->title }}</strong>.</p>

    <p>
        When: {{ $event->starts_at->format('D j M Y, g:i A') }}<br>
        Where: {{ $event->venue }}
    </p>

    {{-- route() builds the full address from APP_URL in .env, so the link works outside the website. --}}
    <p><a href="{{ route('events.show', $event) }}">See the event</a></p>

    <p>If you can't come, please cancel your registration so someone else can take your place.</p>

    <p>Campus Events</p>
</body>
</html>
