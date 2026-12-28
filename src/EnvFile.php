<?php

declare(strict_types=1);

namespace EnvDoctor;

/**
 * Minimal, dependency-free .env parser.
 *
 * Supports comments, blank lines, `export KEY=value`, single/double quotes and
 * inline comments after unquoted values. It never executes or interpolates values.
 */
final class EnvFile
{
    /** @var array<string, string> */
    private array $values = [];

    /** @var list<string> */
    private array $problems = [];

    private function __construct()
    {
    }

    public static function parse(string $contents): self
    {
        $file = new self();
        $lines = preg_split('/\r\n|\r|\n/', $contents) ?: [];

        foreach ($lines as $index => $line) {
            $lineNo = $index + 1;
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            if (str_starts_with($trimmed, 'export ')) {
                $trimmed = ltrim(substr($trimmed, 7));
            }
            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                $file->problems[] = "Line {$lineNo}: expected KEY=value";
                continue;
            }
            $key = trim(substr($trimmed, 0, $pos));
            if ($key === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_.]*$/', $key)) {
                $file->problems[] = "Line {$lineNo}: invalid key";
                continue;
            }
            $value = trim(substr($trimmed, $pos + 1));
            $file->values[$key] = self::cleanValue($value);
        }

        return $file;
    }

    private static function cleanValue(string $value): string
    {
        if ($value === '') {
            return '';
        }
        $first = $value[0];
        if ($first === '"' || $first === "'") {
            $end = strpos($value, $first, 1);
            if ($end !== false) {
                $inner = substr($value, 1, $end - 1);
                return $first === '"' ? stripcslashes($inner) : $inner;
            }
            return substr($value, 1);
        }
        // Unquoted value: strip inline comment preceded by whitespace.
        $hash = strpos($value, ' #');
        if ($hash !== false) {
            $value = substr($value, 0, $hash);
        }
        return trim($value);
    }

    public function get(string $key, ?string $default = null): ?string
    {
        return $this->values[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->values);
    }

    /** @return array<string, string> */
    public function all(): array
    {
        return $this->values;
    }

    /** @return list<string> */
    public function problems(): array
    {
        return $this->problems;
    }

    public function isProduction(): bool
    {
        $env = strtolower((string) $this->get('APP_ENV', 'production'));
        return in_array($env, ['production', 'prod', 'live'], true);
    }

    public function bool(string $key, bool $default = false): bool
    {
        $value = $this->get($key);
        if ($value === null || $value === '') {
            return $default;
        }
        return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
    }
}
