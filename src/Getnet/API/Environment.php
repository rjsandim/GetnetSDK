<?php
namespace Getnet\API;

/**
 * Class Environment
 *
 * @package Getnet\API
 */
class Environment
{

    const DEFAULT_TIMEOUT = 60;

    private $api;

    /**
     * Tempo limite, em segundos, para abrir a conexão
     *
     * @var int
     */
    private $connectTimeout = self::DEFAULT_TIMEOUT;

    /**
     * Tempo limite, em segundos, da requisição inteira
     *
     * @var int
     */
    private $timeout = self::DEFAULT_TIMEOUT;

    /**
     *
     * @param string $api
     *
     */
    private function __construct($api)
    {
        $this->api = $api;
    }

    /**
     * Ambiente com URL base informada, para apontar o SDK a um servidor de simulação
     * em desenvolvimento e teste.
     *
     * @param string $apiUrl URL base sem o caminho, ex.: http://localhost:8080
     * @return Environment
     * @throws \InvalidArgumentException
     */
    public static function custom($apiUrl)
    {
        $apiUrl = rtrim(trim((string) $apiUrl), '/');

        if (! preg_match('#^https?://[^/]+#i', $apiUrl)) {
            throw new \InvalidArgumentException('A URL base do ambiente deve começar com http:// ou https://');
        }

        return new Environment($apiUrl);
    }

    /**
     *
     * @return Environment
     */
    public static function sandbox()
    {
        return new Environment('https://api-sandbox.getnet.com.br');
    }

    /**
     *
     * @return Environment
     */
    public static function homolog()
    {
        return new Environment('https://api-homologacao.getnet.com.br');
    }

    /**
     *
     * @return Environment
     */
    public static function production()
    {
        return new Environment('https://api.getnet.com.br');
    }

    /**
     * Gets the environment's Api URL
     *
     * @return string the Api URL
     */
    public function getApiUrl()
    {
        return $this->api;
    }

    /**
     *
     * @return int segundos
     */
    public function getConnectTimeout()
    {
        return $this->connectTimeout;
    }

    /**
     *
     * @param int $seconds
     * @return Environment
     * @throws \InvalidArgumentException
     */
    public function setConnectTimeout($seconds)
    {
        $this->connectTimeout = $this->validateTimeout($seconds);

        return $this;
    }

    /**
     *
     * @return int segundos
     */
    public function getTimeout()
    {
        return $this->timeout;
    }

    /**
     *
     * @param int $seconds
     * @return Environment
     * @throws \InvalidArgumentException
     */
    public function setTimeout($seconds)
    {
        $this->timeout = $this->validateTimeout($seconds);

        return $this;
    }

    /**
     * Zero desligaria o tempo limite no cURL, por isso só aceita inteiro positivo.
     *
     * @param mixed $seconds
     * @return int
     * @throws \InvalidArgumentException
     */
    private function validateTimeout($seconds)
    {
        if (! is_int($seconds) || $seconds < 1) {
            throw new \InvalidArgumentException('O tempo limite deve ser um inteiro de segundos maior que zero');
        }

        return $seconds;
    }
}