<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Maximum depth for inline comments on the task page
    |--------------------------------------------------------------------------
    | Comments deeper than this will be visible only on the thread page
    | (via Continue thread link).
    */
    'max_depth' => env('COMMENTS_MAX_DEPTH', 2),
];
