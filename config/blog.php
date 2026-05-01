<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Home API — default category id (any level: main or subcategory)
    |--------------------------------------------------------------------------
    |
    | Used when GET /api/home is called without ?main_category_id=
    | Mobile apps can still pass main_category_id on every request.
    |
    */
    'home_main_category_id' => filled(env('HOME_MAIN_CATEGORY_ID'))
        ? (int) env('HOME_MAIN_CATEGORY_ID')
        : null,

];
