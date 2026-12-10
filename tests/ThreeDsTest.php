<?php

namespace Tests;

use Getnet\API\AuthorizeResponse;
use Getnet\API\Exception\GetnetException;
use Getnet\API\Getnet;
use Getnet\API\Request;

class ThreeDsTest extends TestBase
{
    private function getnetMock(string $urlPath, array $params, $response): Getnet
    {
        $mock = \Mockery::mock(Getnet::class);
        $mock->shouldAllowMockingProtectedMethods();

        $requestMock = \Mockery::mock(Request::class);
        $expectation = $requestMock->shouldReceive('post')->once()->with($mock, $urlPath, $params);
        if ($response instanceof \Exception) {
            $expectation->andThrow($response);
        } else {
            $expectation->andReturn($response);
        }

        $mock->shouldReceive('generateRequest')->andReturn($requestMock);
        $mock->shouldReceive('threeDsToken', 'threeDsAuthentication', 'threeDsAuthenticationResult')->passthru();
        $mock->shouldReceive('authorizeAuthenticated', 'authorizeAuthenticatedConfirm', 'authorizeAuthenticatedCancel')
            ->passthru();
        $mock->shouldReceive('getDebug')->andReturn(false);

        return $mock;
    }

    public function testThreeDsTokenPostsToTokensEndpoint()
    {
        $params = ['total_amount' => '1.00', 'currency' => 'BRL'];
        $response = ['access_token' => 'jwt'];

        $result = $this->getnetMock('/v1/3ds/tokens', $params, $response)->threeDsToken($params);

        $this->assertSame($response, $result);
    }

    public function testThreeDsAuthenticationPostsToAuthenticationsEndpoint()
    {
        $params = ['token' => 'jwt'];
        $response = ['status' => 'PENDING_AUTHENTICATION'];

        $result = $this->getnetMock('/v1/3ds/authentications', $params, $response)->threeDsAuthentication($params);

        $this->assertSame($response, $result);
    }

    public function testThreeDsAuthenticationResultPostsToResultsEndpoint()
    {
        $params = ['token' => 'jwt', 'token_challenge' => 'challenge'];
        $response = ['status' => 'AUTHENTICATION_SUCCESSFUL'];

        $result = $this->getnetMock('/v1/3ds/authentications/results', $params, $response)
            ->threeDsAuthenticationResult($params);

        $this->assertSame($response, $result);
    }

    public function testThreeDsThrowsWhenRequestFails()
    {
        $failure = new GetnetException('{"message":"Bad Request"}', 100);

        $this->expectException(GetnetException::class);
        $this->expectExceptionMessage('Bad Request');

        $this->getnetMock('/v1/3ds/tokens', [], $failure)->threeDsToken([]);
    }

    public function testThreeDsThrowsWhenResponseIsNotJsonObject()
    {
        $this->expectException(GetnetException::class);
        $this->expectExceptionMessage('Invalid response from 3DS API');

        $this->getnetMock('/v1/3ds/authentications', [], null)->threeDsAuthentication([]);
    }

    public function testAuthorizeAuthenticatedPostsAuthenticationResult()
    {
        $params = ['order_id' => 'orderCode123', 'amount' => 1000, 'eci' => '05', 'ucaf' => 'cavv', 'xid' => 'xid'];
        $response = ['payment_id' => 'payment123', 'status' => 'APPROVED', 'authorization_code' => '123456'];

        $result = $this->getnetMock('/v1/payments/authenticated', $params, $response)->authorizeAuthenticated($params);

        $this->assertInstanceOf(AuthorizeResponse::class, $result);
        $this->assertSame('APPROVED', $result->getStatus());
        $this->assertSame('payment123', $result->getPaymentId());
    }

    public function testAuthorizeAuthenticatedReturnsErrorStatusWhenRequestFails()
    {
        $failure = new GetnetException('{"message":"Bad Request"}', 100);

        $result = $this->getnetMock('/v1/payments/authenticated', [], $failure)->authorizeAuthenticated([]);

        $this->assertSame('ERROR', $result->getStatus());
    }

    public function testAuthorizeAuthenticatedConfirmPostsAmountAndPaymentMethod()
    {
        $params = ['payment_method' => 'CREDIT', 'amount' => 1000];
        $response = ['payment_id' => 'payment123', 'status' => 'CONFIRMED'];

        $result = $this->getnetMock('/v1/payments/authenticated/payment123/confirm', $params, $response)
            ->authorizeAuthenticatedConfirm('payment123', 1000, 'CREDIT');

        $this->assertSame('CONFIRMED', $result->getStatus());
    }

    public function testAuthorizeAuthenticatedCancelPostsPaymentMethod()
    {
        $params = ['payment_method' => 'CREDIT'];
        $response = ['payment_id' => 'payment123', 'status' => 'CANCELED'];

        $result = $this->getnetMock('/v1/payments/authenticated/payment123/cancel', $params, $response)
            ->authorizeAuthenticatedCancel('payment123', 'CREDIT');

        $this->assertSame('CANCELED', $result->getStatus());
    }
}
