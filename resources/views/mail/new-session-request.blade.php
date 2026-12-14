{{-- Plain HTML, not Markdown: the client's text must never turn into headings, lists, links or code. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New session request</title>
</head>
<body style="margin:0; padding:24px; background:#f7faf8; color:#17211d; font-family:Arial, Helvetica, sans-serif; font-size:16px; line-height:1.5;">
    <div style="max-width:560px; margin:0 auto; padding:24px; background:#ffffff; border:1px solid #b4cbbf; border-radius:8px;">
        <h1 style="margin:0 0 16px; font-size:22px; font-weight:normal;">New session request</h1>

        <p style="margin:0 0 16px;">
            <strong>Name:</strong> {{ $sessionRequest->name }}<br>
            <strong>Email:</strong> {{ $sessionRequest->email }}<br>
            @if ($sessionRequest->phone)
                <strong>Phone:</strong> {{ $sessionRequest->phone }}<br>
            @endif
            <strong>Session:</strong> {{ $sessionRequest->service->name ?? 'Not sure yet' }}
            @if ($sessionRequest->goal)
                <br><strong>Brings them:</strong> {{ $sessionRequest->goal->getLabel() }}
            @endif
            @if ($sessionRequest->referral_source)
                <br><strong>Heard from:</strong> {{ $sessionRequest->referral_source->getLabel() }}
            @endif
        </p>

        @if ($sessionRequest->message)
            {{-- Escaped first, then line breaks become <br>, so nothing the client typed is markup. --}}
            <div style="margin:0 0 16px; padding:16px; background:#dcebe3; border-radius:6px;">{!! nl2br(e($sessionRequest->message), false) !!}</div>
        @endif

        <p style="margin:0 0 24px;">Reply to this email to answer {{ $sessionRequest->name }} directly.</p>

        <a href="{{ $adminUrl }}" style="display:inline-block; padding:12px 20px; background:#17211d; color:#ffffff; text-decoration:none; border-radius:6px;">Open requests</a>
    </div>
</body>
</html>
