<?php

namespace RkLabs\Installer\Support;

/**
 * Builds the buyer's .env from the shipped template (.env.example by default).
 *
 * Always starts from the template, never from a half-written .env, then sets the
 * site address, a fresh APP_KEY (or keeps the existing one) and the database settings.
 */
class EnvWriter
{
    /**
     * @param  array{app_url: string, db_connection: string, db_host?: ?string, db_port?: int|string|null, db_database?: ?string, db_username?: ?string, db_password?: ?string}  $input
     */
    public static function build(array $input): string
    {
        $template = (string) config('installer.env_template', base_path('.env.example'));

        if (! is_file($template)) {
            throw new \RuntimeException(__('installer::installer.environment.template_missing'));
        }

        $content = (string) file_get_contents($template);
        $values = (array) config('installer.env_defaults', []);
        $values['APP_URL'] = rtrim($input['app_url'], '/');
        $values['APP_KEY'] = self::existingKey() ?? 'base64:'.base64_encode(random_bytes(32));
        $values['INSTALLED'] = 'false';

        $driver = $input['db_connection'];
        $values['DB_CONNECTION'] = $driver;

        if ($driver === 'sqlite') {
            $path = (string) config('installer.sqlite_path', database_path('database.sqlite'));
            if (! is_dir(dirname($path))) {
                mkdir(dirname($path), 0755, true);
            }
            if (! is_file($path)) {
                touch($path);
            }
            $values['DB_DATABASE'] = $path;
            foreach (['DB_HOST', 'DB_PORT', 'DB_USERNAME', 'DB_PASSWORD'] as $unused) {
                $content = self::comment($content, $unused);
            }
        } else {
            $values['DB_HOST'] = (string) ($input['db_host'] ?? '127.0.0.1');
            $values['DB_PORT'] = (string) ($input['db_port'] ?? self::defaultPort($driver));
            $values['DB_DATABASE'] = (string) ($input['db_database'] ?? '');
            $values['DB_USERNAME'] = (string) ($input['db_username'] ?? '');
            $values['DB_PASSWORD'] = (string) ($input['db_password'] ?? '');
        }

        foreach ($values as $key => $value) {
            $content = self::setValue($content, (string) $key, (string) $value);
        }

        return $content;
    }

    public static function defaultPort(string $driver): int
    {
        return $driver === 'pgsql' ? 5432 : 3306;
    }

    public static function setValue(string $content, string $key, string $value): string
    {
        $line = $key.'='.self::quote($value);
        $pattern = '/^\s*#?\s*'.preg_quote($key, '/').'\s*=.*/m';

        if (preg_match($pattern, $content)) {
            // A callback, so "$1" inside a value is never read as a pattern reference.
            return preg_replace_callback($pattern, static fn (): string => $line, $content, 1) ?? $content;
        }

        return rtrim($content).PHP_EOL.$line.PHP_EOL;
    }

    public static function readValue(string $content, string $key): ?string
    {
        if (preg_match('/^[ \t]*'.preg_quote($key, '/').'[ \t]*=[ \t]*(.*)$/m', $content, $m) !== 1) {
            return null;
        }

        $value = trim($m[1]);

        if (preg_match('/^"(.*)"$/s', $value, $q)) {
            return stripcslashes($q[1]);
        }

        return trim(preg_replace('/\s+#.*$/', '', $value) ?? $value);
    }

    /**
     * Quote values .env would misread (spaces, #, $, quotes, backslashes).
     */
    protected static function quote(string $value): string
    {
        if (preg_match('/[\r\n]/', $value)) {
            throw new \InvalidArgumentException(__('installer::installer.environment.no_line_breaks'));
        }

        if (preg_match('#^[A-Za-z0-9_./:+=@-]*$#D', $value)) {
            return $value;
        }

        return '"'.addcslashes($value, '\\"$').'"';
    }

    protected static function comment(string $content, string $key): string
    {
        $pattern = '/^[ \t]*'.preg_quote($key, '/').'[ \t]*=.*$/m';

        return preg_replace_callback($pattern, static fn (array $m): string => '# '.ltrim($m[0]), $content) ?? $content;
    }

    protected static function existingKey(): ?string
    {
        $path = base_path('.env');

        if (! is_file($path)) {
            return null;
        }

        $key = self::readValue((string) file_get_contents($path), 'APP_KEY');

        return $key !== null && $key !== '' ? $key : null;
    }
}
