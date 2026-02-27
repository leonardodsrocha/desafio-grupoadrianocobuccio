<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | DOC/TED Processing Delay
    |--------------------------------------------------------------------------
    |
    | Number of seconds to wait before a DOC/TED transfer is actually settled
    | (i.e. the recipient's balance is credited). The sender's balance is
    | debited immediately to prevent double-spending.
    |
    | Change this value here — or override it via the DOC_TED_DELAY_SECONDS
    | environment variable — without touching any other file.
    |
    */
    'doc_ted_delay_seconds' => (int) env('DOC_TED_DELAY_SECONDS', 10),

];
