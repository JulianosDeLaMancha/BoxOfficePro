<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Api;

use Xylis\BoxOfficePro\BoxOfficeClient;
use Xylis\BoxOfficePro\Exception\BoxOfficeExceptionInterface;

/**
 * Theaters, circuits (chains) and the custom theater groups of a company.
 *
 * @throws BoxOfficeExceptionInterface from every method
 */
final readonly class Theaters
{
    public function __construct(
        private BoxOfficeClient $client,
    ) {
    }

    /**
     * @return array<mixed>|null null when no theater has this id
     */
    public function theater(string $theaterId): ?array
    {
        $data = Operation::run($this->client, 'theaters/Theater', ['theaterId' => $theaterId]);

        return Operation::objectAt($data, 'viewer', 'theater');
    }

    /**
     * @return list<array<mixed>> the theaters the account manages
     */
    public function relatedTheaterList(): array
    {
        $data = Operation::run($this->client, 'theaters/RelatedTheaterList');

        return Operation::listAt($data, 'viewer', 'relatedTheaters');
    }

    /**
     * @return list<array<mixed>> the theaters of the circuit, 3000 at most
     */
    public function circuitTheaterList(string $circuitId): array
    {
        $data = Operation::run($this->client, 'theaters/CircuitTheaterList', ['circuitId' => $circuitId]);

        return Operation::listAt($data, 'viewer', 'theaters');
    }

    /**
     * @return list<array<mixed>>
     */
    public function search(string $query, int $first = 20): array
    {
        $data = Operation::run($this->client, 'theaters/TheaterSearch', ['query' => $query, 'first' => $first]);

        return Operation::pluck(Operation::listAt($data, 'viewer', 'search'), 'theater');
    }

    /**
     * @param string|null $countryCode ISO 3166-1 alpha-2, in any case: the API ignores an uppercase one
     *
     * @return list<array<mixed>> circuits, with their id and name
     */
    public function circuitSearch(string $query, ?string $countryCode = null, int $first = 20): array
    {
        $data = Operation::run($this->client, 'theaters/CircuitSearch', [
            'query' => $query,
            'countryCode' => null === $countryCode ? null : strtolower($countryCode),
            'first' => $first,
        ]);

        return Operation::pluck(Operation::listAt($data, 'viewer', 'search'), 'chain');
    }

    /**
     * @param string $companyId the `viewer.company.id` of the account: without it the API returns the groups of every company
     *
     * @return list<array<mixed>>
     */
    public function theaterGroupList(string $companyId): array
    {
        $data = Operation::run($this->client, 'theaters/TheaterGroupList', ['companyId' => $companyId]);

        return Operation::listAt($data, 'viewer', 'theaterGroups');
    }
}
