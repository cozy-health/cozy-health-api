<?php

namespace App\Services\Provider;

use App\Models\ProviderAccessLog;
use App\Models\ProviderClientLink;
use Illuminate\Http\Request;

class ProviderAudit
{
    /** Open dashboard pages reload every few seconds. An identical read inside this window is one access. */
    public const REPEAT_READ_MINUTES = 15;

    public static function record(Request $request, ProviderClientLink $link, string $action, string $resourceType, ?string $resourceId = null): void
    {
        self::write($request, [
            'provider_id' => $link->provider_id, 'user_id' => $link->user_id, 'link_id' => $link->id,
            'action' => $action, 'resource_type' => $resourceType, 'resource_id' => $resourceId,
        ]);
    }

    /** Changes are always logged. Reads are logged again after the window, or from another device. */
    public static function write(Request $request, array $attributes): void
    {
        $attributes += ['user_id' => null, 'link_id' => null, 'resource_id' => null,
            'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()];
        if (in_array($attributes['action'], ['view', 'list'], true)) {
            $repeat = ProviderAccessLog::where('created_at', '>', now()->subMinutes(self::REPEAT_READ_MINUTES));
            foreach ($attributes as $column => $value) {
                $repeat->where($column, $value);
            }
            if ($repeat->exists()) {
                return;
            }
        }
        ProviderAccessLog::create($attributes);
    }
}
