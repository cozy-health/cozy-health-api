<?php

use App\Mail\BetaInviteMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('renders the beta invitation with the name escaped and a text alternative', function () {
    $mail = new BetaInviteMail('Ada <script>', 'Sam Sender');
    expect($mail->render())->not->toContain('<script>')->toContain('Hi Ada &lt;script&gt;,', 'Test Cozy Health', 'Sam Sender');
    $mail->assertSeeInText('Sam Sender');
});

it('does not let a guest send a beta invitation', function () {
    Mail::fake();
    $this->postJson('/api/v1/admin/emails/beta-invite', ['name' => 'Ada', 'email' => 'ada@example.test'])->assertUnauthorized();
    Mail::assertNothingQueued();
});

it('inlines the face background in previews and links it in delivered mail', function () {
    expect(\App\Services\AdminEmailRegistry::preview('beta-invite')->render())->not->toContain('/images/mood-faces-2.png');
    config(['app.url' => 'https://api.example.test', 'mail.default' => 'array', 'mail.mailers.array' => ['transport' => 'array']]);
    $mail = new BetaInviteMail('Ada', 'Sam Sender');
    $html = '';
    $mail->withSymfonyMessage(function ($message) use (&$html) { $html = $message->getHtmlBody(); });
    Mail::to('preview@example.test')->sendNow($mail);
    expect($html)->toContain('https://api.example.test/images/mood-faces-2.png');
});
