#!/usr/bin/env php
<?php

// Simple PHP development server router
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);

// Route API requests to the API file
if (strpos($path, '/api/') === 0) {
    require __DIR__ . '/api/products.php';
} else {
    return false; // Serve static files
}
