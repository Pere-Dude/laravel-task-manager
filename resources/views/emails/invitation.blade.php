<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('invitation.mail_subject', ['app' => config('app.name')]) }}</title>
</head>
<body style="font-family:sans-serif; background: #f3f4f6; margin: 0; padding: 20px;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <h1 style="font-size: 24px; margin: 0 0 16px;">
            {{ __('invitation.heading', ['app' => config('app.name')]) }}
        </h1>
        <p style="font-size: 16px; line-height: 1.5; margin: 0 0 16px;">
            {{ __('invitation.intro') }}
        </p>
        <p style="font-size: 16px; line-height: 1.5; margin: 0 0 16px;">
            {{ __('invitation.role_label') }}: <strong>{{ ucfirst($invitation->role) }}</strong>
        </p>
        
        <a href="{{ $acceptUrl }}" style="display: inline-block; background: #2563eb; color: #ffffff; padding: 12px 24px; border-radius: 6px; text-decoration: none; font-weight: 600; margin: 16px 0;">
            {{ __('invitation.button_accept') }}
        </a>
        
        <p style="font-size: 16px; line-height: 1.5; margin: 0 0 16px;">
            {{ __('invitation.link_fallback') }}:
        </p>

        <p style="font-size: 16px; line-height: 1.5; margin: 0 0 16px;">
            {{ $acceptUrl }}
        </p>
        
        <p style="font-size: 16px; line-height: 1.5; margin: 0 0 16px;">
            {{ __('invitation.expires_at', ['date' => $invitation->expires_at->format('Y-m-d H:i')]) }}
        </p>
        
        <p style="font-size: 16px; line-height: 1.5; margin: 0 0 16px;">
            {{ __('invitation.signature', ['app' => config('app.name')]) }}
        </p>
    </div>
</body>
</html>