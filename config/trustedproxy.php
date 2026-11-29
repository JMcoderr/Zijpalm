<?php

$proxies = array_values(array_filter(
    array_map(trim(...), explode(',', (string) env('TRUSTED_PROXIES', ''))),
    static fn (string $proxy): bool => $proxy !== '',
));

foreach ($proxies as $proxy) {
    [$ip, $prefix] = array_pad(explode('/', $proxy, 2), 2, null);
    $maxPrefix = str_contains($ip, ':') ? 128 : 32;

    if (! filter_var($ip, FILTER_VALIDATE_IP) || ($prefix !== null && (! ctype_digit($prefix) || (int) $prefix < 1 || (int) $prefix > $maxPrefix))) {
        throw new InvalidArgumentException('TRUSTED_PROXIES must contain only explicit IP addresses or CIDR ranges with a non-zero prefix.');
    }
}

return ['proxies' => $proxies];
