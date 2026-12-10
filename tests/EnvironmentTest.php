<?php

namespace Tests;

use Getnet\API\Environment;
use Getnet\API\Exception\GetnetException;
use Getnet\API\Getnet;
use PHPUnit\Framework\TestCase;

class EnvironmentTest extends TestCase
{
    private const KEY_SESSION = 'getnet_environment_test';

    protected function tearDown(): void
    {
        unset($_SESSION[self::KEY_SESSION]);
    }

    public function testDefaultTimeoutsKeepSixtySeconds()
    {
        $environment = Environment::production();

        $this->assertSame(60, $environment->getTimeout());
        $this->assertSame(60, $environment->getConnectTimeout());
    }

    public function testTimeoutsAreConfigurable()
    {
        $environment = Environment::sandbox()->setTimeout(8)->setConnectTimeout(3);

        $this->assertSame(8, $environment->getTimeout());
        $this->assertSame(3, $environment->getConnectTimeout());
    }

    /**
     * @dataProvider invalidTimeoutProvider
     */
    public function testTimeoutRejectsNonPositiveInteger($seconds)
    {
        $this->expectException(\InvalidArgumentException::class);

        Environment::sandbox()->setTimeout($seconds);
    }

    /**
     * @dataProvider invalidTimeoutProvider
     */
    public function testConnectTimeoutRejectsNonPositiveInteger($seconds)
    {
        $this->expectException(\InvalidArgumentException::class);

        Environment::sandbox()->setConnectTimeout($seconds);
    }

    public function invalidTimeoutProvider(): array
    {
        return [
            'zero' => [0],
            'negativo' => [-1],
            'texto' => ['10'],
            'decimal' => [1.5],
            'nulo' => [null],
        ];
    }

    public function testCustomEnvironmentUsesGivenUrlWithoutTrailingSlash()
    {
        $environment = Environment::custom(' http://localhost:8080/ ');

        $this->assertSame('http://localhost:8080', $environment->getApiUrl());
    }

    /**
     * @dataProvider invalidUrlProvider
     */
    public function testCustomEnvironmentRejectsUrlWithoutHttpScheme($url)
    {
        $this->expectException(\InvalidArgumentException::class);

        Environment::custom($url);
    }

    public function invalidUrlProvider(): array
    {
        return [
            'vazia' => [''],
            'sem esquema' => ['localhost:8080'],
            'outro esquema' => ['ftp://localhost'],
            'so esquema' => ['http://'],
        ];
    }

    public function testRequestGoesToCustomUrlAndStopsAtConfiguredTimeout()
    {
        // Servidor local que aceita a conexão e nunca responde
        $server = stream_socket_server('tcp://127.0.0.1:0');
        $this->assertNotFalse($server);
        $address = stream_socket_get_name($server, false);

        $environment = Environment::custom('http://' . $address)->setTimeout(1)->setConnectTimeout(1);

        // Token em sessão para o construtor não chamar a autenticação
        $_SESSION[self::KEY_SESSION] = [
            'access_token' => 'token-de-teste',
            'generated' => microtime(true),
            'expires_in' => 3600,
        ];
        $getnet = new Getnet('client', 'secret', $environment, self::KEY_SESSION);

        $start = microtime(true);
        try {
            $getnet->getPayment('8719d0c4-2c3f-4360-abd9-8daf3834fe1f');
            $this->fail('A requisição deveria ter estourado o tempo limite');
        } catch (GetnetException $e) {
            $elapsed = microtime(true) - $start;
        } finally {
            fclose($server);
        }

        $this->assertStringContainsString('curl_error', $e->getMessage());
        $this->assertGreaterThanOrEqual(0.9, $elapsed);
        $this->assertLessThan(5, $elapsed);
    }
}
