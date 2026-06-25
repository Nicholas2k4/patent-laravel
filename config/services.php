<?php

return [

    'patent_api' => [
        'url'   => env('PATENT_API_URL', 'http://localhost:8000'),
        'token' => env('PATENT_API_TOKEN'),
    ],

    'patent_llm_api' => [
        'url'   => env('PATENT_LLM_API_URL', 'http://localhost:8001'),
        'token' => env('PATENT_LLM_API_TOKEN'),
    ],

];
