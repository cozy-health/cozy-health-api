@php
    // Delivered mail loads the background from the API; previews have no message, so inline it.
    $moodBg = isset($message) && empty($previewLogo)
        ? rtrim((string) config('app.url'), '/').'/images/mood-bg.png'
        : 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('images/mood-bg.png')));
@endphp
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="color-scheme" content="light only"><meta name="supported-color-schemes" content="light only"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title', 'Cozy Health')</title>
</head>
<body style="margin:0;padding:0;background:#FFFDF8;background-image:linear-gradient(#FFFDF8,#FFFDF8);color:#14213D;-webkit-text-fill-color:#14213D;font-family:'Trebuchet MS',Arial,Helvetica,sans-serif;-webkit-text-size-adjust:100%">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#FFFDF8" style="background-color:#FFFDF8;background-image:linear-gradient(#FFFDF8,#FFFDF8)"><tr><td align="center">
<!--[if mso]><table role="presentation" width="640" cellpadding="0" cellspacing="0" border="0"><tr><td><![endif]-->
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:640px">
<tr>
<td width="25%" height="5" bgcolor="#0460D8" style="font-size:0;line-height:0">&nbsp;</td>
<td width="25%" height="5" bgcolor="#00BC4C" style="font-size:0;line-height:0">&nbsp;</td>
<td width="25%" height="5" bgcolor="#F25C05" style="font-size:0;line-height:0">&nbsp;</td>
<td width="25%" height="5" bgcolor="#F2CB05" style="font-size:0;line-height:0">&nbsp;</td>
</tr>
<tr><td colspan="4" background="{{ $moodBg }}" bgcolor="#FFFDF8" style="background-color:#FFFDF8;background-image:url('{{ $moodBg }}');background-repeat:no-repeat;background-position:top center;padding:40px 28px 56px;overflow-wrap:anywhere;word-break:break-word">
<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
<td width="54" valign="middle"><img src="{{ $previewLogo ?? (isset($message) ? $message->embed(public_path('images/cozy-logo.png')) : 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('images/cozy-logo.png')))) }}" width="48" height="48" alt="Cozy Health" style="display:block;border:0;width:48px;height:48px"></td>
<td valign="middle" style="font-size:19px;font-weight:bold;color:#14213D;-webkit-text-fill-color:#14213D">Cozy Health</td>
</tr></table>
<h1 style="margin:48px 0 20px;font-size:30px;line-height:1.25;color:#14213D;-webkit-text-fill-color:#14213D">@yield('title')</h1>
<div style="font-size:17px;line-height:1.7;color:#14213D;-webkit-text-fill-color:#14213D">@yield('content')</div>
<p style="margin:28px 0 0;padding-top:18px;border-top:1px solid #E6E9EF;font-size:13px;line-height:1.7;color:#4A5568;-webkit-text-fill-color:#4A5568">@yield('footnote')<br><a href="mailto:team@cozyhealth.org" style="color:#0460D8;-webkit-text-fill-color:#0460D8">team@cozyhealth.org</a></p>
</td></tr>
</table>
<!--[if mso]></td></tr></table><![endif]-->
</td></tr></table>
</body></html>
