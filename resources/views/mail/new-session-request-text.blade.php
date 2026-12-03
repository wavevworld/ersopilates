{{-- Plain-text part: output is not HTML, so values are printed raw instead of as HTML entities. --}}
New session request

Name: {!! $sessionRequest->name !!}
Email: {!! $sessionRequest->email !!}
@if ($sessionRequest->phone)
Phone: {!! $sessionRequest->phone !!}
@endif
Session: {!! $sessionRequest->service->name ?? 'Not sure yet' !!}
@if ($sessionRequest->message)

{!! $sessionRequest->message !!}
@endif

Reply to this email to answer {!! $sessionRequest->name !!} directly.

Open requests: {!! $adminUrl !!}
