<?php
// Basic configuration for database connection.
// Adjust credentials to match your local MySQL settings.
const DB_HOST = '127.0.0.1';
const DB_NAME = 'survey_app';
const DB_USER = 'root';
const DB_PASS = '';

// Base path of the app (e.g., "/itvp/public"). Must start with "/" and no trailing slash.
const BASE_PATH = '/itvp/public';

ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');

