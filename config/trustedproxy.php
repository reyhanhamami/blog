<?php

// Read by Laravel's TrustProxies middleware. Leave empty unless the app is reachable only through a proxy.
// "*" trusts the direct peer, which is correct for the Docker stack because its port is bound to 127.0.0.1.
return [
    'proxies' => env('TRUSTED_PROXIES'),
];
