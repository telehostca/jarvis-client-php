<?php

/*
|--------------------------------------------------------------------------
| Jarvis Client Configuration
|--------------------------------------------------------------------------
|
| Expose your app's health and metrics to the Jarvis autonomous monitoring
| agent. Jarvis polls the /jarvis/health endpoint registered by this package
| and reports anomalies via WhatsApp.
|
| Quick start:
|   1. Set JARVIS_TOKEN in your .env (get it from your Jarvis dashboard)
|   2. Define metrics below as closures
|   3. That's it — Jarvis now monitors this app
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Bearer Token
    |--------------------------------------------------------------------------
    |
    | Token that Jarvis sends in the Authorization header to authenticate.
    | Get this token from your Jarvis dashboard when you register this app.
    | NEVER commit it to version control.
    |
    */
    'token' => env('JARVIS_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Endpoint Path
    |--------------------------------------------------------------------------
    |
    | The URL path where Jarvis will poll for health data.
    | Default: /jarvis/health
    |
    */
    'path' => env('JARVIS_PATH', '/jarvis/health'),

    /*
    |--------------------------------------------------------------------------
    | Auto-register Route
    |--------------------------------------------------------------------------
    |
    | If true, the package automatically registers the health endpoint.
    | Set to false if you want to define the route manually (e.g. with
    | custom middleware or a different path pattern).
    |
    */
    'auto_register_route' => true,

    /*
    |--------------------------------------------------------------------------
    | Additional Middleware
    |--------------------------------------------------------------------------
    |
    | Extra middleware to apply to the route, on top of the default auth
    | middleware. Useful for rate limiting or custom throttling.
    |
    */
    'middleware' => [
        // 'throttle:30,1',
    ],

    /*
    |--------------------------------------------------------------------------
    | App Version (optional)
    |--------------------------------------------------------------------------
    |
    | Reported in the payload so you can track which version is running.
    |
    */
    'app_version' => env('APP_VERSION', '1.0'),

    /*
    |--------------------------------------------------------------------------
    | Metrics
    |--------------------------------------------------------------------------
    |
    | Closures that return scalar or array values representing metrics
    | about your application. Each closure runs on every poll request.
    |
    | Failures in one metric are isolated — they're returned as
    | {"error": "..."} in the payload without breaking the rest.
    |
    | Examples:
    |
    |   'users_active' => fn () => \App\Models\User::where('suspended', false)->count(),
    |
    |   'revenue_today' => fn () => \App\Models\Order::whereDate('created_at', today())->sum('total'),
    |
    |   'queue' => fn () => [
    |       'pending' => \DB::table('jobs')->count(),
    |       'failed_total' => \DB::table('failed_jobs')->count(),
    |       'failed_1h' => \DB::table('failed_jobs')
    |           ->where('failed_at', '>=', now()->subHour())->count(),
    |   ],
    |
    */
    'metrics' => [
        //
    ],

    /*
    |--------------------------------------------------------------------------
    | Alerts
    |--------------------------------------------------------------------------
    |
    | Closures that return ['severity' => 'info|warning|critical', 'message' => ...]
    | or null (no alert). These are signals you want Jarvis to explicitly surface.
    |
    | Example:
    |
    |   'disk_space_low' => fn () => disk_free_space('/') < 1_000_000_000
    |       ? ['severity' => 'critical', 'message' => 'Less than 1GB disk free']
    |       : null,
    |
    */
    'alerts' => [
        //
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Fields
    |--------------------------------------------------------------------------
    |
    | Anything that doesn't fit as metric or alert but is useful context.
    | Returned in payload.custom[] as-is.
    |
    */
    'custom' => [
        //
    ],

];
