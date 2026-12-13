<?php

namespace RkLabs\Installer\Tests\Unit;

use RkLabs\Installer\Support\EnvWriter;
use RkLabs\Installer\Tests\TestCase;

class EnvWriterTest extends TestCase
{
    protected function template(string $content): void
    {
        file_put_contents($this->tmp.'/.env.example', $content);
        config(['installer.env_template' => $this->tmp.'/.env.example', 'installer.sqlite_path' => $this->tmp.'/db.sqlite']);
    }

    public function test_mysql_settings_are_written_and_quoted(): void
    {
        $this->template("APP_NAME=Demo\nAPP_KEY=\nDB_CONNECTION=sqlite\n# DB_HOST=127.0.0.1\nDB_PASSWORD=\n");

        $env = EnvWriter::build([
            'app_url' => 'https://shop.example.com/', 'db_connection' => 'mysql', 'db_host' => 'db',
            'db_port' => 3306, 'db_database' => 'shop', 'db_username' => 'u', 'db_password' => 'p@ss word$1#x',
        ]);

        $this->assertStringContainsString("APP_URL=https://shop.example.com\n", $env);
        $this->assertStringContainsString("DB_CONNECTION=mysql\n", $env);
        $this->assertStringContainsString("DB_HOST=db\n", $env);
        $this->assertStringContainsString('DB_PASSWORD="p@ss word\$1#x"', $env);
        $this->assertMatchesRegularExpression('/^APP_KEY=base64:\S{44}$/m', $env);
        $this->assertSame('p@ss word$1#x', EnvWriter::readValue($env, 'DB_PASSWORD'));
        $this->assertStringContainsString("APP_DEBUG=false\n", $env);
    }

    public function test_sqlite_creates_the_file_and_comments_server_settings(): void
    {
        $this->template("DB_CONNECTION=mysql\nDB_HOST=127.0.0.1\nDB_PORT=3306\nDB_USERNAME=root\nDB_PASSWORD=\n");

        $env = EnvWriter::build(['app_url' => 'http://localhost', 'db_connection' => 'sqlite']);

        $this->assertFileExists($this->tmp.'/db.sqlite');
        $this->assertStringContainsString('DB_DATABASE='.$this->tmp.'/db.sqlite', $env);
        $this->assertStringContainsString('# DB_HOST=127.0.0.1', $env);
        $this->assertNull(EnvWriter::readValue($env, 'DB_HOST'));
    }

    public function test_line_breaks_are_refused(): void
    {
        $this->template("APP_KEY=\n");
        $this->expectException(\InvalidArgumentException::class);

        EnvWriter::build(['app_url' => 'http://localhost', 'db_connection' => 'mysql', 'db_host' => "x\nAPP_DEBUG=true"]);
    }

    public function test_missing_template_is_reported(): void
    {
        config(['installer.env_template' => $this->tmp.'/missing']);
        $this->expectException(\RuntimeException::class);

        EnvWriter::build(['app_url' => 'http://localhost', 'db_connection' => 'sqlite']);
    }
}
