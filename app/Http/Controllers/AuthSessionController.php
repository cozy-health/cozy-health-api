<?php

namespace App\Http\Controllers;

use App\Models\Provider;
use App\Models\User;
use App\Services\AuthSessions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthSessionController extends Controller
{
    public function refresh(Request $request, AuthSessions $sessions)
    {
        $data = $request->validate(['refresh_token' => ['required', 'string', 'size:64', 'regex:/^[a-f0-9]+$/']]);
        $provider = $request->is('api/v1/provider/*');
        return DB::transaction(function () use ($data, $request, $provider, $sessions) {
            $table = $provider ? 'provider_refresh_tokens' : 'refresh_tokens';
            $row = DB::table($table)->where('token_hash', hash('sha256', $data['refresh_token']))->lockForUpdate()->first();
            abort_unless($row && ! $row->revoked_at && now()->lt($row->expires_at), 401, 'Refresh token expired or revoked.');
            $owner = ($provider ? Provider::class : User::class)::whereKey($row->user_id)->lockForUpdate()->first();
            abort_unless($owner && $owner->is_active && ($provider || $owner->role === 'user'), 401, 'Session is unavailable.');
            DB::table($table)->where('id', $row->id)->update(['revoked_at' => now()]);
            $owner->tokens()->whereKey($row->access_token_id)->delete();
            return response()->json(['success' => true, 'data' => $sessions->issue(
                $owner, $request, $row->device_name, false, accountDeviceId: $row->account_device_id ?? null
            )])
                ->header('Cache-Control', 'private, no-store');
        }, 3);
    }

    public function revokeRefresh(Request $request, AuthSessions $sessions)
    {
        $data = $request->validate(['refresh_token' => ['required', 'string', 'size:64']]);
        DB::table($sessions->table($request->user()))->where('user_id', $request->user()->id)
            ->where('token_hash', hash('sha256', $data['refresh_token']))->update(['revoked_at' => now()]);
        return response()->json(['success' => true]);
    }

    public function index(Request $request)
    {
        if ($request->query('group_by') === 'device') {
            return $this->devices($request);
        }
        $current = $request->user()->currentAccessToken()?->id;
        $rows = $request->user()->tokens()->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->get()
            ->map(fn ($token) => ['id' => $token->id, 'device' => $token->name, 'ip' => $token->ip_address,
                'last_used' => $token->last_used_at?->toIso8601String() ?? $token->created_at?->toIso8601String(), 'is_current' => $token->id === $current]);
        return response()->json(['success' => true, 'data' => $rows])->header('Cache-Control', 'private, no-store');
    }

    public function destroy(Request $request, string $id, AuthSessions $sessions)
    {
        if (preg_match('/^device-([1-9][0-9]*)$/D', $id, $match)) {
            $sessions->revokeDevice($request->user(), (int) $match[1]);
            return response()->json(['success' => true]);
        }
        $token = $request->user()->tokens()->whereKey($id)->firstOrFail();
        DB::transaction(fn () => $sessions->revokeOne($request->user(), $token->id));
        return response()->json(['success' => true]);
    }

    private function devices(Request $request)
    {
        $user = $request->user();
        $current = $user->currentAccessToken()?->id;
        $active = $user->tokens()->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))->get();
        $byDevice = $active->whereNotNull('account_device_id')->groupBy('account_device_id');
        $refreshable = DB::table('refresh_tokens')->where('user_id', $user->id)
            ->whereNotNull('account_device_id')->whereNull('revoked_at')->where('expires_at', '>', now())
            ->distinct()->pluck('account_device_id')->flip();
        $rows = DB::table('account_devices')->where('user_id', $user->id)->orderByDesc('last_active_at')->get()
            ->map(function ($device) use ($byDevice, $refreshable, $current) {
                $tokens = $byDevice->get($device->id, collect());
                $lastUsed = $tokens->max(fn ($token) => $token->last_used_at?->toDateTimeString());
                return [
                    'id' => 'device-'.$device->id,
                    'device' => $device->name,
                    'last_used' => \Illuminate\Support\Carbon::parse(max($lastUsed, $device->last_active_at))->toIso8601String(),
                    'is_current' => $tokens->contains('id', $current),
                    'signed_in' => $tokens->isNotEmpty() || $refreshable->has($device->id),
                ];
            })->concat($active->whereNull('account_device_id')->map(fn ($token) => [
                'id' => $token->id,
                'device' => $token->name,
                'last_used' => ($token->last_used_at ?? $token->created_at)?->toIso8601String(),
                'is_current' => $token->id === $current,
                'signed_in' => true,
            ]))->values();
        return response()->json(['success' => true, 'data' => $rows])->header('Cache-Control', 'private, no-store');
    }

    public function destroyAll(Request $request, AuthSessions $sessions)
    {
        DB::transaction(fn () => $sessions->revoke($request->user()));
        return response()->json(['success' => true]);
    }

    public function password(Request $request, AuthSessions $sessions)
    {
        $data = $request->validate(['current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', new \App\Rules\StrongPassword]]);
        DB::transaction(function () use ($request, $data, $sessions) {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless(Hash::check($data['current_password'], $user->password), 422, 'Current password was not accepted.');
            $user->update(['password' => $data['password']]);
            $sessions->revoke($user, $request->user()->currentAccessToken()?->id);
        });
        return response()->json(['success' => true, 'message' => 'Password changed. Other devices signed out.']);
    }
}
