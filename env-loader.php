<?php
// Minimal .env loader — no composer package needed. Reads KEY=VALUE
// lines from .env (same folder) into getenv()/$_ENV so the rest of
// the app can keep calling getenv('GEMINI_API_KEY') same as before.
// Safe to require multiple times.

if (!function_exists('load_dotenv')) {
    function load_dotenv(string $path): void {
        if (!is_file($path) || !is_readable($path)) return;
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') continue;
            if (!str_contains($line, '=')) continue;
            [$name, $value] = array_map('trim', explode('=', $line, 2));
            $value = trim($value, "\"'");
            if ($name === '') continue;
            // Don't clobber a real env var already set at the OS/server level.
            if (getenv($name) === false) {
                putenv("{$name}={$value}");
                $_ENV[$name]    = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
}

load_dotenv(__DIR__ . '/.env');
