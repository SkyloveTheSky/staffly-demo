<?php

return [
    'enabled' => (bool) env('DEMO_MODE', false),
    'registration_recipient' => env('DEMO_REGISTRATION_RECIPIENT', 'hello@n-ovira.com'),
];
