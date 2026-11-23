<?php

return [
    /*
    | URL segment of the customer portal: /{locale}/{prefix}/... (route NAMES stay "portal.*").
    | Switch to a subdomain later by setting DASH_DOMAIN and uncommenting 'domain'.
    */
    'prefix' => env('DASH_PREFIX', 'dash'),
    // 'domain' => env('DASH_DOMAIN'),  // uncomment when subdomain is ready (e.g. dash.softel.dz)

];
