<?php

return [
    'takeover_hours' => max(1, (int) env('INQUIRY_TAKEOVER_HOURS', 24)),
    'admin_takeover_hours' => max(1, (int) env('INQUIRY_ADMIN_TAKEOVER_HOURS', 48)),
];
