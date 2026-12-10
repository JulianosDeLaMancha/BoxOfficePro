<?php

declare(strict_types=1);

namespace Xylis\BoxOfficePro\Api;

/**
 * Optional filters shared by the Boxoffice Live statistics.
 */
final readonly class BoliveFilters
{
    /**
     * @param list<string>|null $circuitIdList
     * @param list<string>|null $countryCodeList    ISO 3166-1 alpha-2, in any case
     * @param list<string>|null $marketIdList
     * @param list<string>|null $customMarketIdList
     * @param list<string>|null $movieIdList
     * @param list<string>|null $studioIdList
     * @param list<string>|null $theaterIdList
     * @param list<string>|null $attributeTagList
     * @param string|null       $audioVersion       VO or DUBBED
     */
    public function __construct(
        public ?array $circuitIdList = null,
        public ?array $countryCodeList = null,
        public ?array $marketIdList = null,
        public ?array $customMarketIdList = null,
        public ?array $movieIdList = null,
        public ?array $studioIdList = null,
        public ?array $theaterIdList = null,
        public ?array $attributeTagList = null,
        public ?string $audioVersion = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toVariables(): array
    {
        return [
            'circuitIds' => $this->circuitIdList,
            'countryCodes' => null === $this->countryCodeList ? null : array_map(strtolower(...), $this->countryCodeList),
            'marketIds' => $this->marketIdList,
            'customMarketIds' => $this->customMarketIdList,
            'movieIds' => $this->movieIdList,
            'studioIds' => $this->studioIdList,
            'theaterIds' => $this->theaterIdList,
            'attributesTags' => $this->attributeTagList,
            'audioVersion' => $this->audioVersion,
        ];
    }
}
