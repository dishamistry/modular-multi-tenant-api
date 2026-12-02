<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | API Versions
    |--------------------------------------------------------------------------
    |
    | Every supported API version, keyed by its URL segment. The value is the
    | version's sunset date (YYYY-MM-DD) or null while it has no planned end.
    | After the sunset date the version responds with 410 Gone.
    |
    */

    'versions' => [
        'v1' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Deprecation Notice
    |--------------------------------------------------------------------------
    |
    | How many days before its sunset date a version is reported as
    | "deprecated" in the X-Api-Version-Status response header.
    |
    */

    'deprecation' => [
        'notice' => [
            'days' => 30,
        ],
    ],

];
