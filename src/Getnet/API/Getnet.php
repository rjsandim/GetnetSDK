<?php
namespace Getnet\API;

use Getnet\API\Exception\GetnetException;

/**
 * Class Getnet
 *
 * @package Getnet\API
 */
class Getnet
{

    private $client_id;

    private $client_secret;

    private $seller_id;

    private $environment;

    private $authorizationToken;

    private $keySession;

    // TODO add monolog
    private $debug = false;

    /**
     *
     * @param string $client_id
     * @param string $client_secret
     * @param Environment|null $environment
     * @return Getnet
     */
    public function __construct($client_id, $client_secret, Environment $environment = null, $keySession = null)
    {
        if (! $environment) {
            $environment = Environment::production();
        }

        $this->setClientId($client_id);
        $this->setClientSecret($client_secret);
        $this->setEnvironment($environment);
        $this->setKeySession($keySession);

        $request = new Request($this);

        $request->auth($this);
    }

    /**
     *
     * @return string
     */
    public function getClientId()
    {
        return $this->client_id;
    }

    /**
     *
     * @param string $client_id
     */
    public function setClientId($client_id)
    {
        $this->client_id = (string) $client_id;

        return $this;
    }

    /**
     *
     * @return mixed
     */
    public function getClientSecret()
    {
        return $this->client_secret;
    }

    /**
     *
     * @param mixed $client_secret
     */
    public function setClientSecret($client_secret)
    {
        $this->client_secret = (string) $client_secret;

        return $this;
    }

    public function getSellerId()
    {
        return $this->seller_id;
    }

    public function setSellerId($seller_id)
    {
        $this->seller_id = (string) $seller_id;

        return $this;
    }

    /**
     *
     * @return Environment
     */
    public function getEnvironment()
    {
        return $this->environment;
    }

    /**
     *
     * @param Environment $environment
     */
    public function setEnvironment(Environment $environment)
    {
        $this->environment = $environment;

        return $this;
    }

    /**
     *
     * @return mixed
     */
    public function getAuthorizationToken()
    {
        return $this->authorizationToken;
    }

    /**
     *
     * @param mixed $authorizationToken
     */
    public function setAuthorizationToken($authorizationToken)
    {
        $this->authorizationToken = (string) $authorizationToken;

        return $this;
    }

    /**
     *
     * @return mixed
     */
    public function getKeySession()
    {
        return $this->keySession;
    }

    /**
     *
     * @param mixed $keySession
     */
    public function setKeySession($keySession)
    {
        $this->keySession = (string) $keySession;
    }

    /**
     *
     * @return bool|null
     */
    public function getDebug()
    {
        return $this->debug;
    }

    /**
     *
     * @param bool|null $debug
     */
    public function setDebug($debug = false)
    {
        $this->debug = $debug;

        return $this;
    }

    /**
     *
     * @param Transaction $transaction
     * @return BaseResponse|AuthorizeResponse
     */
    public function authorize(Transaction $transaction)
    {
        try {
            if ($this->debug) {
                print $transaction->toJSON();
            }

            $request = new Request($this);

            $response = null;
            if ($transaction->getCredit()) {
                $response = $request->post($this, "/v1/payments/credit", $transaction->toJSON());
            } elseif ($transaction->getDebit()) {
                $response = $request->post($this, "/v1/payments/debit", $transaction->toJSON());
            } else {
                throw new GetnetException("Error select credit or debit");
            }

            $authresponse = new AuthorizeResponse();
            $authresponse->mapperJson($response);

            return $authresponse;
        } catch (\Exception $e) {
            return $this->generateErrorResponse($e);
        }
    }

    /**
     *
     * @param mixed $payment_id
     * @return BaseResponse|AuthorizeResponse
     */
    public function authorizeConfirm($payment_id, $amount)
    {
        $bodyParams = array(
            'amount' => $amount
        );

        try {
            if ($this->debug) {
                print json_encode($bodyParams);
            }

            $request = new Request($this);
            $response = $request->post($this, "/v1/payments/credit/" . $payment_id . "/confirm", $bodyParams);

            $authresponse = new AuthorizeResponse();
            $authresponse->mapperJson($response);

            return $authresponse;
        } catch (\Exception $e) {
            return $this->generateErrorResponse($e);
        }
    }

    /**
     *
     * @param mixed $payment_id
     * @param mixed $payer_authentication_response
     * @return BaseResponse|AuthorizeResponse
     */
    public function authorizeConfirmDebit($payment_id, $payer_authentication_response)
    {
        $bodyParams = array(
            "payer_authentication_response" => $payer_authentication_response
        );

        try {
            if ($this->debug) {
                print json_encode($bodyParams);
            }

            $request = new Request($this);
            $response = $request->post($this, "/v1/payments/debit/" . $payment_id . "/authenticated/finalize", json_encode($bodyParams));

            $authresponse = new AuthorizeResponse();
            $authresponse->mapperJson($response);

            return $authresponse;
        } catch (\Exception $e) {
            return $this->generateErrorResponse($e);
        }
    }

    /**
     * Estorna ou desfaz transações feitas no mesmo dia (D0).
     *
     * @param string $payment_id
     * @param int|string $amount_val
     * @return AuthorizeResponse|BaseResponse
     */
    public function authorizeCancel($payment_id, $amount_val)
    {
        $bodyParams = array(
            "amount" => $amount_val
        );

        try {
            if ($this->debug) {
                print json_encode($bodyParams);
            }

            $request = new Request($this);
            $response = $request->post($this, "/v1/payments/credit/" . $payment_id . "/cancel", json_encode($bodyParams));

            $authresponse = new AuthorizeResponse();
            $authresponse->mapperJson($response);

            return $authresponse;
        } catch (\Exception $e) {
            return $this->generateErrorResponse($e);
        }
    }

    /**
     * Solicita o cancelamento de transações que foram realizadas há mais de 1 dia (D+n).
     *
     * @param mixed $payment_id
     * @param mixed $cancel_amount
     * @param mixed $cancel_custom_key
     * @return AuthorizeResponse|BaseResponse
     */
    public function cancelTransaction($payment_id, $cancel_amount, $cancel_custom_key)
    {
        $bodyParams = array(
            "payment_id" => $payment_id,
            "cancel_amount" => $cancel_amount,
            "cancel_custom_key" => $cancel_custom_key
        );

        try {
            if ($this->debug) {
                print json_encode($bodyParams);
            }

            $request = new Request($this);
            $response = $request->post($this, "/v1/payments/cancel/request", json_encode($bodyParams));
            $authresponse = new AuthorizeResponse();
            $authresponse->mapperJson($response);

            return $authresponse;
        } catch (\Exception $e) {
            return $this->generateErrorResponse($e);
        }
    }

    /**
     * Retorna Solicitações de cancelmento feitas pelo endpoit cancelTransaction (D+n).
     *
     * @param string $cancelRequestId
     * @return AuthorizeResponse|BaseResponse
     */
    public function getCancelTransactionByRequestId($cancelRequestId)
    {
        try {
            $request = $this->generateRequest($this);
            $response = $request->get($this, "/v1/payments/cancel/request/" . $cancelRequestId);
            $authresponse = new AuthorizeResponse();
            $authresponse->mapperJson($response);
            return $authresponse;
        } catch (\Exception $e) {
            return $this->generateErrorResponse($e);
        }
    }

    /**
     * Retorna Solicitações de cancelmento feitas pelo endpoit cancelTransaction (D+n), pela chave do cliente.
     *
     * A rota é sem barra antes da query: com `/v1/payments/cancel/request/?cancel_custom_key=` a Getnet
     * responde 404 "No static resource", inclusive para cancelamento concluído.
     *
     * @param string $cancelRequestClientKey
     * @return AuthorizeResponse|BaseResponse
     */
    public function getCancelRequestByClientKey($cancelRequestClientKey)
    {
        try {
            $request = $this->generateRequest($this);
            $response = $request->get(
                $this,
                "/v1/payments/cancel/request?cancel_custom_key=" . rawurlencode($cancelRequestClientKey)
            );
            $authresponse = new AuthorizeResponse();
            $authresponse->mapperJson($response);
            return $authresponse;
        } catch (\Exception $e) {
            return $this->generateErrorResponse($e);
        }
    }

    /**
     * Consulta um pagamento pelo payment_id.
     *
     * Ao contrário dos demais métodos, a falha não vira resposta com status ERROR: ERROR é
     * um status real de transação, e quem consulta precisa distinguir "a Getnet disse ERROR"
     * de "não consegui perguntar à Getnet".
     *
     * @param string $payment_id
     * @return PaymentInfoResponse
     * @throws \Getnet\API\Exception\GetnetException quando a consulta falha
     */
    public function getPayment($payment_id)
    {
        $request = $this->generateRequest($this);
        $response = $request->get($this, "/v1/payments/info/" . rawurlencode($payment_id));

        return new PaymentInfoResponse($response);
    }

    /**
     * Gera o token do 3DS, que a biblioteca getnet_3DS.js usa para coletar os dados do dispositivo.
     *
     * @param array $params Corpo da chamada, com os nomes da API (snake_case)
     * @return array Resposta da API
     * @throws \Getnet\API\Exception\GetnetException quando a chamada falha
     */
    public function threeDsToken(array $params)
    {
        return $this->postThreeDs("/v1/3ds/tokens", $params);
    }

    /**
     * Envia os dados da compra e do cartão para autenticação 3DS; a resposta diz se há desafio.
     *
     * @param array $params Corpo da chamada, com os nomes da API (snake_case)
     * @return array Resposta da API
     * @throws \Getnet\API\Exception\GetnetException quando a chamada falha
     */
    public function threeDsAuthentication(array $params)
    {
        return $this->postThreeDs("/v1/3ds/authentications", $params);
    }

    /**
     * Consulta o resultado da autenticação 3DS depois do desafio do emissor.
     *
     * @param array $params Corpo da chamada, com os nomes da API (snake_case)
     * @return array Resposta da API
     * @throws \Getnet\API\Exception\GetnetException quando a chamada falha
     */
    public function threeDsAuthenticationResult(array $params)
    {
        return $this->postThreeDs("/v1/3ds/authentications/results", $params);
    }

    /**
     * Autoriza um pagamento já autenticado pelo 3DS (POST /v1/payments/authenticated).
     *
     * O corpo vai como array, com os nomes da API: além dos dados do pagamento (order_id, amount,
     * currency, transaction_type, number_installments, payment_method, card...), leva o resultado
     * da autenticação: eci, ucaf, xid, tdsdsxid e tdsver.
     *
     * @param array $params Corpo da chamada, com os nomes da API (snake_case)
     * @return BaseResponse|AuthorizeResponse
     */
    public function authorizeAuthenticated(array $params)
    {
        return $this->postAuthenticatedPayment("/v1/payments/authenticated", $params);
    }

    /**
     * Confirma (captura) um pagamento autenticado pelo 3DS que foi autorizado com captura tardia.
     *
     * @param string $payment_id
     * @param int|string $amount Valor a capturar, em centavos
     * @param string $payment_method CREDIT ou DEBIT
     * @return BaseResponse|AuthorizeResponse
     */
    public function authorizeAuthenticatedConfirm($payment_id, $amount, $payment_method)
    {
        $bodyParams = array(
            'payment_method' => $payment_method,
            'amount' => $amount
        );
        $url_path = "/v1/payments/authenticated/" . rawurlencode($payment_id) . "/confirm";

        return $this->postAuthenticatedPayment($url_path, $bodyParams);
    }

    /**
     * Cancela um pagamento autenticado pelo 3DS.
     *
     * @param string $payment_id
     * @param string $payment_method CREDIT ou DEBIT
     * @return BaseResponse|AuthorizeResponse
     */
    public function authorizeAuthenticatedCancel($payment_id, $payment_method)
    {
        $bodyParams = array(
            'payment_method' => $payment_method
        );
        $url_path = "/v1/payments/authenticated/" . rawurlencode($payment_id) . "/cancel";

        return $this->postAuthenticatedPayment($url_path, $bodyParams);
    }

    /**
     * Como nos demais métodos de autorização, a falha vira resposta com status ERROR.
     *
     * @param string $url_path
     * @param array $params
     * @return BaseResponse|AuthorizeResponse
     */
    private function postAuthenticatedPayment($url_path, array $params)
    {
        try {
            if ($this->debug) {
                print json_encode($params);
            }

            $request = $this->generateRequest($this);
            $response = $request->post($this, $url_path, $params);

            $authresponse = new AuthorizeResponse();
            $authresponse->mapperJson($response);

            return $authresponse;
        } catch (\Exception $e) {
            return $this->generateErrorResponse($e);
        }
    }

    /**
     * Como no getPayment, a falha não vira resposta com status ERROR: quem chama precisa
     * distinguir "a Getnet respondeu" de "não consegui falar com a Getnet". Resposta que
     * não é um objeto JSON também conta como falha.
     *
     * @param string $url_path
     * @param array $params
     * @return array
     * @throws \Getnet\API\Exception\GetnetException
     */
    private function postThreeDs($url_path, array $params)
    {
        $request = $this->generateRequest($this);
        $response = $request->post($this, $url_path, $params);

        if (! is_array($response)) {
            throw new \Getnet\API\Exception\GetnetException("Invalid response from 3DS API", 100);
        }

        return $response;
    }

    protected function generateRequest(Getnet $credentials): Request
    {
        return new Request($credentials);
    }

    /**
     *
     * @param Transaction $transaction
     * @return BaseResponse|BoletoRespose
     */
    public function boleto(Transaction $transaction)
    {
        try {
            if ($this->debug) {
                print $transaction->toJSON();
            }

            $request = new Request($this);
            $response = $request->post($this, "/v1/payments/boleto", $transaction->toJSON());

            $boletoresponse = new BoletoRespose();
            $boletoresponse->mapperJson($response);
            $boletoresponse->setBaseUrl($request->getBaseUrl());
            $boletoresponse->generateLinks();

            return $boletoresponse;
        } catch (\Exception $e) {
            return $this->generateErrorResponse($e);
        }
    }

    /**
     * Payment confirmation is sent via notifications
     *
     * @param PixTransaction $pix
     * @return BaseResponse|PixResponse
     * @link https://developers.getnet.com.br/api#tag/Notificacoes-1.0
     */
    public function pix(PixTransaction $pix)
    {
        try {
            if ($this->debug) {
                print $pix->toJSON();
            }

            $request = new Request($this);
            $response = $request->post($this, "/v1/payments/qrcode/pix", $pix->toJSON());

            $pixResponse = new PixResponse();
            // Add fields do not return in response
            $pixResponse->mapperJson($pix->toArray());
            // Add response fields
            $pixResponse->mapperJson($response);

            return $pixResponse;
        } catch (\Exception $e) {
            return $this->generateErrorResponse($e);
        }
    }
    
    /**
     * 
     * @param \Exception $e
     * @return \Getnet\API\BaseResponse
     */
    private function generateErrorResponse($e)
    {
        $error = new BaseResponse();
        $error->mapperJson(json_decode($e->getMessage(), true));
        
        if (empty($error->getStatus())) {
            $error->setStatus(Transaction::STATUS_ERROR);
        }
        
        return $error;
    }
}