@extends('emails.mood-layout')
@section('title'){{ 'Hello '.$providerName.',' }}@endsection
@section('content')
<p>Your provider account is ready. You can sign in to your dashboard even if you do not have any patients yet.</p>
@include('emails.partials.mood-button', ['url' => $portalUrl, 'label' => 'Open provider dashboard'])
<h2 style="font-size:18px;margin:28px 0 8px">Add your first patient</h2>
<ol style="margin:0;padding-left:22px;font-size:15px;line-height:1.8"><li>A patient sends you a connection invitation through Cozy.</li><li>Sign in using the email address that received the invitation.</li><li>Choose <strong>Accept patient invitation</strong>, enter the emailed code, review their sharing choices, and select <strong>Agree &amp; connect</strong>.</li></ol>
<p>Take care,<br><strong>The Cozy Health team</strong></p>
@endsection
@section('footnote')Patients control what they share and can change or revoke access at any time. Creating an account does not certify professional credentials.@endsection
