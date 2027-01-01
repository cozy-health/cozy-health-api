<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RestrictAdminAnalyticsToken
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->user()?->currentAccessToken();
        // Personal display settings do not grant access to any management or patient data.
        if ($token instanceof \Laravel\Sanctum\PersonalAccessToken
            && in_array($token->name, ['cozy-admin-management-v1', 'cozy-admin-dashboard'], true)
            && $request->is('api/v1/admin/workspace-preferences')
            && in_array($request->method(), ['GET', 'PATCH'], true)) {
            return $next($request);
        }
        if ($token instanceof \Laravel\Sanctum\PersonalAccessToken && $token->name === 'cozy-admin-management-v1') {
            $path = preg_replace('#^api/v1/admin/#', '', $request->path());
            if (preg_match('#^community-moderation(?:/bans(?:/[a-f0-9-]{36}/lift)?|/appeals/[a-f0-9-]{36}/review)?$#', $path)) return $next($request);
            if (preg_match('#^support/[1-9][0-9]*/(?:thread|replies|messages/[a-f0-9-]{36}/retry)$#', $path)
                || preg_match('#^privacy-requests(?:/[a-f0-9-]{36}(?:/process)?)?$#', $path)) return $next($request);
            if (preg_match('#^articles(?:/[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}(?:/publish)?)?$#', $path)) return $next($request);
            $allowed = preg_match('#^(student-school-requests(/[a-f0-9-]+/review)?|student-email-domains(/\d+)?|development-access(/[a-f0-9-]+)?|operations/summary|auth/(session|logout)|metrics/(overview|usage|retention|safety|insights)|content/(moods|expressions|triggers|coping|communities|challenges|packages)(/\d+)?|users(/\d+)?|quizzes(/preview|/\d+(/publish)?)?|reports(/\d+(/target)?)?|support(/\d+)?|subscriptions(/history)?|age-cases(/[a-f0-9-]+/resolve)?|student-applications(/[a-f0-9-]+/(evidence|review))?|emails(/test|/beta-invite|/[a-z-]+/preview)?|community/(posts|comments|members)(/[a-f0-9-]+)?)$#', $path);
            abort_unless($allowed, 403, 'This credential grants scoped admin access only.');
        }
        if ($token instanceof \Laravel\Sanctum\PersonalAccessToken && $token->name === 'cozy-admin-dashboard') {
            $allowed = $request->is('api/v1/admin/metrics/*', 'admin/metrics/*',
                'api/v1/admin/auth/session', 'api/v1/admin/auth/logout');
            abort_unless($allowed, 403, 'This credential grants aggregate analytics access only.');
        }
        return $next($request);
    }
}
