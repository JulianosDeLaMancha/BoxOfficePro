# BoxOffice Pro PHP client

PHP 8.4 client and Symfony bundle for the GraphQL API behind [app.boxoffice.com](https://app.boxoffice.com).

BoxOffice does not document this API: it is the one its web app calls.
The queries of the helpers are subsets of the queries the web app sends, so they match the schema as long as the web app does,
but BoxOffice can change the API without notice.

## Installation

```bash
composer require xylis/boxoffice-pro
```

The client talks HTTP through PSR-18, so it needs a PSR-18 client and PSR-17 factories:
Symfony HttpClient with `nyholm/psr7`, or Guzzle 7.

## Usage

### Plain PHP, with Symfony HttpClient

```php
use Symfony\Component\HttpClient\Psr18Client;
use Xylis\BoxOfficePro\Api\Showtimes;
use Xylis\BoxOfficePro\BoxOfficeClient;

$http = new Psr18Client(); // a PSR-18 client, a request factory and a stream factory at once
$client = new BoxOfficeClient($email, $password, $http, $http, $http);

$data = $client->execute('query { viewer { company { id name } } }');

$showtimeList = new Showtimes($client)->theaterShowtimeList(
    'VGhlYXRlcjpQNDgzNw==',
    new DateTimeImmutable('today'),
    new DateTimeImmutable('+6 days'),
    'fr_FR',
);
```

### Plain PHP, with Guzzle

```php
$factory = new GuzzleHttp\Psr7\HttpFactory();
$client = new BoxOfficeClient($email, $password, new GuzzleHttp\Client(), $factory, $factory);
```

### Symfony bundle

Register `Xylis\BoxOfficePro\BoxOfficeProBundle` (Flex does it), then:

```yaml
# config/packages/box_office_pro.yaml
box_office_pro:
    email: '%env(BOXOFFICE_EMAIL)%'
    password: '%env(BOXOFFICE_PASSWORD)%'
    # http_client: http_client   # Symfony HttpClient service, used through Psr18Client
    # token_cache: cache.app     # PSR-6 pool for the token, null to keep it per process
```

`BoxOfficeClient` and the helpers are then autowirable.

### Command-line examples

`examples/` holds a script per helper class, plus `client.php` for any GraphQL document.
They run from a clone with the dev dependencies installed, and print JSON.
They take the same variables as the live suite:
`BOXOFFICE_EMAIL` and `BOXOFFICE_PASSWORD`, with the token kept in `var/cache/examples` between runs, or `BOXOFFICE_TOKEN`.

```bash
export BOXOFFICE_TOKEN=$(cat /path/to/token)

examples/client.php viewer
examples/theaters.php search Lyon
examples/showtimes.php theater VGhlYXRlcjpQNDgzNw== today '+2 days'
examples/release-planner.php week | jq -r '.[].releaseList[].movie.title'
examples/client.php query 'query T($id: GraphQLTheaterGlobalId) { viewer { theater(id: $id) { name } } }' '{"id": "VGhlYXRlcjpQNDgzNw=="}'
```

A script without arguments lists its commands, with their arguments and default values.
Dates are anything `DateTimeImmutable` reads (`today`, `+6 days`, `2026-12-24`),
and `''` passes null to a nullable argument: `examples/theaters.php circuit-search Pathe '' 5` searches every country.

## Authentication

The client logs in with `POST /login` on the first request, and sends the JWT it gets as a bearer token.
The API has no refresh token: the client logs in again when the token expires (7 days), or when the API answers 401.

Pass a PSR-6 pool as `$tokenCache` to share the token between processes:
without it, each PHP-FPM request that uses the client logs in.

An account that requires a TOTP code after login gets a `MfaRequiredException`: the client does not handle MFA.

## Helpers

| Class            | Methods                                                                                              |
| ---------------- | ---------------------------------------------------------------------------------------------------- |
| `Theaters`       | `theater`, `relatedTheaterList`, `circuitTheaterList`, `search`, `circuitSearch`, `theaterGroupList` |
| `Movies`         | `movie`, `search`                                                                                    |
| `Showtimes`      | `theaterShowtimeList`, `topTen`                                                                      |
| `BoxofficeLive`  | `liveShowtimeList`, `ranking`, `ticketsTimeSeries`, `ongoingMovieList`                               |
| `ReleasePlanner` | `week`, `studioList`, `weekHistory`, `movieMedia`                                                    |

What they have in common:

- They return arrays decoded from the JSON response.
  A connection that only holds `edges` becomes the list of its nodes; a connection with other members, such as `total`, keeps its shape.
- Ids are the global ids the API returns (`VGhlYXRlcjpQNDgzNw==` is `Theater:P4837` in base64).
- Country codes are ISO 3166-1 alpha-2 in any case: the helpers lowercase them, because the API silently ignores an uppercase one.
- Locales look like `fr_FR`.
- `BoxofficeLive` ranges cover whole cinema days, which start at 3:00 as in the web app.

What the API returns depends on the products of the account:
without Boxoffice Live, `BoxofficeLive` methods throw a `GraphQLException`, and `Showtimes::topTen()` returns an empty list without the showtimes analysis product.

## Errors

Every exception implements `Xylis\BoxOfficePro\Exception\BoxOfficeExceptionInterface`:

| Exception                     | When                                                                         |
| ----------------------------- | ---------------------------------------------------------------------------- |
| `AuthenticationException`     | refused login, or a token fresh from login rejected                          |
| `MfaRequiredException`        | the account requires a TOTP code                                             |
| `GraphQLException`            | the response has `errors`; `$errorList` and the partial `$data` come with it |
| `HttpException`               | another HTTP error, or no response (`$statusCode` is then null)              |
| `UnexpectedResponseException` | the response does not have the expected shape                                |

## Development

```bash
vendor/bin/phpunit --testsuite unit
vendor/bin/phpstan analyse
vendor/bin/php-cs-fixer check
```

The live suite runs every helper against the real API.
It takes `BOXOFFICE_EMAIL` and `BOXOFFICE_PASSWORD`, or a token copied from the web app in `BOXOFFICE_TOKEN`:

```bash
BOXOFFICE_TOKEN=$(cat /path/to/token) vendor/bin/phpunit --testsuite live
```

The API has introspection disabled, but it validates each document before running it:
a validation error has no `path`, an execution error has one.
`BoxofficeLiveLiveTest` relies on this to check the Boxoffice Live documents with an account that lacks the product.

### Updating the queries

`tools/extract-graphql-documents.py` prints the GraphQL documents compiled in the web app bundle, to compare them with `resources/graphql/`.
Download the bundle in its own directory: `index.html`, the entry script it loads, then every `static/*.js` file the scripts reference.
Then:

```bash
python3 -I tools/extract-graphql-documents.py /tmp/boxoffice-queries /path/to/bundle/*.js
```

## License

MIT, see [LICENSE](LICENSE).
