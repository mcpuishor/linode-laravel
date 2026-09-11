<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Linode API Key
    |--------------------------------------------------------------------------
    |
    | This is the API key used to authenticate with the Linode API.
    | You can generate a key from your Linode account dashboard.
    |
    */
    'api_key' => env('LINODE_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | API Version
    |--------------------------------------------------------------------------
    |
    | The version of the Linode API to use.
    |
    */
    'api_version' => 'v4',

    /*
    |--------------------------------------------------------------------------
    | API Base URL
    |--------------------------------------------------------------------------
    |
    | The base URL for the Linode API.
    |
    */
    'api_url' => 'https://api.linode.com',

    /*
    |--------------------------------------------------------------------------
    | Timeout
    |--------------------------------------------------------------------------
    |
    | The timeout for API requests in seconds.
    |
    */
    'timeout' => 30,

    /*
    |--------------------------------------------------------------------------
    | Page Size
    |--------------------------------------------------------------------------
    |
    | How many records to request per page from paginated endpoints. The
    | Linode API accepts a maximum of 500. Set to null to let the API
    | apply its own default.
    |
    */
    'page_size' => env('LINODE_PAGE_SIZE', 100),

    /*
    |--------------------------------------------------------------------------
    | Retry
    |--------------------------------------------------------------------------
    |
    | How many times to retry a request that got no response at all (DNS,
    | refused connection, timeout), and how long to wait between attempts in
    | milliseconds. Error responses are never retried: the API answered, and
    | repeating an answered POST would repeat the action. 0 disables retries.
    |
    */
    'retry' => [
        'times' => env('LINODE_RETRY_TIMES', 0),
        'sleep' => env('LINODE_RETRY_SLEEP', 200),
    ],
];
