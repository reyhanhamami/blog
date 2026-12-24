<?php

/*
 * Addresses or CIDR ranges of the reverse proxy in front of this application, comma separated.
 * Empty means no proxy: forwarded headers are ignored. The empty value is an array on purpose; with null,
 * Laravel trusts every caller whose Host header ends in .on-forge.com or .on-vapor.com, and visitors choose that header.
 *
 * "*" trusts whoever connects directly. Use it only when nothing but the proxy can reach the application.
 */
return [
    'proxies' => env('TRUSTED_PROXIES') ?: [],
];
