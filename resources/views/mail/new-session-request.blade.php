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
{{-- Each line is echoed (and escaped) on its own, so the client's line breaks survive Markdown. --}}
@foreach (preg_split('/\R/', $sessionRequest->message) ?: [] as $line)
{{ $line }}<br>
@endforeach
</x-mail::panel>
@endif

Reply to this email to answer {{ $sessionRequest->name }} directly.

<x-mail::button :url="$adminUrl">
Open requests
</x-mail::button>
</x-mail::message>
