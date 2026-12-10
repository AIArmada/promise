<?php

use App\Platform\PlatformServiceProvider;
use App\Providers\AppServiceProvider;
use Spatie\MediaLibrary\MediaLibraryServiceProvider;

return [
    PlatformServiceProvider::class,
    AppServiceProvider::class,
    MediaLibraryServiceProvider::class,
];
