<?php

use App\Providers\Api\RouteServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\HorizonServiceProvider;
use App\Providers\PathResolverServiceProvider;

return [
    RouteServiceProvider::class,
    AppServiceProvider::class,
    HorizonServiceProvider::class,
    PathResolverServiceProvider::class,
];
