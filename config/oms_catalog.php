<?php

return [
    'token' => env('OMS_CATALOG_TOKEN', ''),
    'mode' => strtoupper((string) env('OMS_CATALOG_MODE', 'SUBCATEGORY')),
    'version' => '1',
    'rate_limit' => (int) env('OMS_CATALOG_RATE_LIMIT', 120),
    'collection_parent_category_id' => env('OMS_COLLECTION_PARENT_CATEGORY_ID'),
    'signed_url_cache_minutes' => (int) env('OMS_SIGNED_URL_CACHE_MINUTES', 60),
    'image_max_bytes' => (int) env('OMS_IMAGE_MAX_BYTES', 12 * 1024 * 1024),
    'video_max_bytes' => (int) env('OMS_VIDEO_MAX_BYTES', 60 * 1024 * 1024),
    'media_queue_connection' => env('OMS_MEDIA_QUEUE_CONNECTION', 'database'),
];
