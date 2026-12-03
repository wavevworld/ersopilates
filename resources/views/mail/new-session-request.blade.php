<x-mail::message>
# New session request

**Name:** {{ $sessionRequest->name }}<br>
**Email:** {{ $sessionRequest->email }}<br>
@if ($sessionRequest->phone)
**Phone:** {{ $sessionRequest->phone }}<br>
@endif
**Session:** {{ $sessionRequest->service->name ?? 'Not sure yet' }}

@if ($sessionRequest->message)
<x-mail::panel>
{{ $sessionRequest->message }}
</x-mail::panel>
@endif

Reply to this email to answer {{ $sessionRequest->name }} directly.

<x-mail::button :url="$adminUrl">
Open requests
</x-mail::button>
</x-mail::message>
