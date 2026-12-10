<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Tests;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\Response\MockResponse;
use Xylis\BoxOfficePro\Exception\AuthenticationException;
use Xylis\BoxOfficePro\Exception\GraphQLException;
use Xylis\BoxOfficePro\Exception\HttpException;
use Xylis\BoxOfficePro\Exception\MfaRequiredException;
use Xylis\BoxOfficePro\Exception\UnexpectedResponseException;

final class BoxOfficeClientTest extends TestCase
{
    public function testExecuteLogsInThenSendsTheQueryWithTheToken(): void
    {
        $token = MockApi::token();
        $login = MockApi::login($token);
        $query = MockApi::json(['data' => ['viewer' => ['id' => 'Vmlld2VyOjE=']]]);

        $data = MockApi::client([$login, $query])->execute('query Viewer($id: ID) { viewer { id } }', ['id' => '1']);

        self::assertSame(['viewer' => ['id' => 'Vmlld2VyOjE=']], $data);

        self::assertSame('POST', $login->getRequestMethod());
        self::assertSame('https://boapp-api.boxoffice.com/login', $login->getRequestUrl());
        self::assertSame(['email' => 'jane.doe@example.com', 'password' => 'secret'], MockApi::requestBody($login));

        self::assertSame('https://boapp-api.boxoffice.com/graphql', $query->getRequestUrl());
        self::assertContains("Authorization: Bearer {$token}", MockApi::requestHeaderList($query));
        self::assertContains('Content-Type: application/json', MockApi::requestHeaderList($query));
        self::assertSame(
            ['query' => 'query Viewer($id: ID) { viewer { id } }', 'variables' => ['id' => '1']],
            MockApi::requestBody($query),
        );
    }

    public function testEmptyVariablesAreSentAsAnObject(): void
    {
        $query = MockApi::json(['data' => []]);

        MockApi::client([MockApi::login(), $query])->execute('{ __typename }');

        self::assertStringContainsString('"variables":{}', MockApi::rawRequestBody($query));
    }

    public function testTheTokenIsReusedUntilItExpires(): void
    {
        $client = MockApi::client([
            MockApi::login(),
            MockApi::json(['data' => ['n' => 1]]),
            MockApi::json(['data' => ['n' => 2]]),
        ]);

        self::assertSame(['n' => 1], $client->execute('{ n }'));
        self::assertSame(['n' => 2], $client->execute('{ n }'));
    }

    public function testAnExpiredTokenTriggersANewLogin(): void
    {
        $secondToken = MockApi::token();
        $secondQuery = MockApi::json(['data' => ['n' => 2]]);
        $client = MockApi::client([
            MockApi::login(MockApi::token(expiresIn: 10)),
            MockApi::json(['data' => ['n' => 1]]),
            MockApi::login($secondToken),
            $secondQuery,
        ]);

        $client->execute('{ n }');
        $client->execute('{ n }');

        self::assertContains("Authorization: Bearer {$secondToken}", MockApi::requestHeaderList($secondQuery));
    }

    public function testA401LogsInAgainAndRetriesOnce(): void
    {
        $client = MockApi::client([
            MockApi::login(),
            MockApi::json(['status' => 401, 'message' => 'invalid token...'], 401),
            MockApi::login(),
            MockApi::json(['data' => ['n' => 1]]),
        ]);

        self::assertSame(['n' => 1], $client->execute('{ n }'));
    }

    public function testA401WithAFreshTokenThrows(): void
    {
        $client = MockApi::client([
            MockApi::login(),
            MockApi::json(['message' => 'invalid token...'], 401),
            MockApi::login(),
            MockApi::json(['message' => 'invalid token...'], 401),
        ]);

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('invalid token...');

        $client->execute('{ n }');
    }

    public function testARefusedLoginThrows(): void
    {
        $client = MockApi::client([MockApi::json(['message' => 'Wrong credentials'], 401)]);

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('BoxOffice refused the login (HTTP 401): Wrong credentials');

        $client->execute('{ n }');
    }

    public function testAnAccountWaitingForItsTotpCodeThrows(): void
    {
        $token = MockApi::token(claims: ['mfaIsEnabled' => true, 'mfaIsRequired' => true, 'totpIsEnabled' => true]);
        $client = MockApi::client([MockApi::login($token)]);

        $this->expectException(MfaRequiredException::class);

        $client->execute('{ n }');
    }

    public function testAnAccountWithMfaEnabledButNotRequiredLogsIn(): void
    {
        $token = MockApi::token(claims: ['mfaIsEnabled' => true, 'mfaIsRequired' => false, 'totpIsEnabled' => false]);
        $client = MockApi::client([MockApi::login($token), MockApi::json(['data' => ['n' => 1]])]);

        self::assertSame(['n' => 1], $client->execute('{ n }'));
    }

    public function testAValidationErrorThrowsAGraphQLException(): void
    {
        $client = MockApi::client([
            MockApi::login(),
            MockApi::json(['errors' => [[
                'message' => 'Internal error',
                'extensions' => ['validationErrorCode' => 'INTROSPECTION_DISABLED', 'code' => 'GRAPHQL_VALIDATION_FAILED'],
            ]]], 400),
        ]);

        $this->expectException(GraphQLException::class);
        $this->expectExceptionMessage('GraphQL error: Internal error (INTROSPECTION_DISABLED)');

        $client->execute('{ __schema { types { name } } }');
    }

    public function testAGraphQLExceptionKeepsThePartialData(): void
    {
        $client = MockApi::client([
            MockApi::login(),
            MockApi::json([
                'data' => ['viewer' => ['id' => '1', 'theater' => null]],
                'errors' => [['message' => 'Not allowed'], ['message' => 'Not allowed either']],
            ]),
        ]);

        try {
            $client->execute('{ viewer { id theater { id } } }');
            self::fail('A GraphQLException was expected.');
        } catch (GraphQLException $exception) {
            self::assertSame('GraphQL error: Not allowed and 1 other error(s)', $exception->getMessage());
            self::assertCount(2, $exception->errorList);
            self::assertSame(['viewer' => ['id' => '1', 'theater' => null]], $exception->data);
        }
    }

    public function testAServerErrorThrowsAnHttpException(): void
    {
        $client = MockApi::client([MockApi::login(), new MockResponse('<html>Bad gateway</html>', ['http_code' => 502])]);

        try {
            $client->execute('{ n }');
            self::fail('An HttpException was expected.');
        } catch (HttpException $exception) {
            self::assertSame(502, $exception->statusCode);
            self::assertNull($exception->body);
        }
    }

    public function testANetworkErrorThrowsAnHttpExceptionWithoutStatus(): void
    {
        $client = MockApi::client([MockApi::login(), new MockResponse('', ['error' => 'Could not resolve host'])]);

        try {
            $client->execute('{ n }');
            self::fail('An HttpException was expected.');
        } catch (HttpException $exception) {
            self::assertNull($exception->statusCode);
            self::assertStringContainsString('Could not resolve host', $exception->getMessage());
        }
    }

    public function testASuccessWithoutDataThrows(): void
    {
        $client = MockApi::client([MockApi::login(), MockApi::json(['unexpected' => true])]);

        $this->expectException(UnexpectedResponseException::class);

        $client->execute('{ n }');
    }

    public function testTheTokenCacheSavesALoginAcrossClients(): void
    {
        $cache = new ArrayAdapter();
        MockApi::client([MockApi::login(), MockApi::json(['data' => ['n' => 1]])], $cache)->execute('{ n }');

        $secondClient = MockApi::client([MockApi::json(['data' => ['n' => 2]])], $cache);

        self::assertSame(['n' => 2], $secondClient->execute('{ n }'));
    }

    public function testAnExpiredCachedTokenIsReplaced(): void
    {
        $cache = new ArrayAdapter();
        MockApi::client([MockApi::login(MockApi::token(expiresIn: 10)), MockApi::json(['data' => []])], $cache)->execute('{ n }');

        $freshToken = MockApi::token();
        $query = MockApi::json(['data' => ['n' => 2]]);
        MockApi::client([MockApi::login($freshToken), $query], $cache)->execute('{ n }');

        self::assertContains("Authorization: Bearer {$freshToken}", MockApi::requestHeaderList($query));
    }
}
