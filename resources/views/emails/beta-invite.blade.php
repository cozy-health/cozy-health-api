@extends('emails.mood-layout')
@section('title'){{ 'Hi '.$recipientName.',' }}@endsection
@section('content')
<p>I'm inviting you to test the Cozy Health provider dashboard before we open it more widely.</p>
<p>Create an account, look around, then reply and tell me what confused you or didn't work. Honest is more useful than polite.</p>
@include('emails.partials.mood-button', ['url' => $portalUrl, 'label' => 'Test Cozy Health'])
<p>Thank you,<br><strong>{{ $senderName }}</strong><br>Cozy Health</p>
@endsection
@section('footnote')Please don't enter real patient information during the beta.@endsection
