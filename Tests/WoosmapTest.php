<?php

declare(strict_types=1);

/*
 * This file is part of the Geocoder package.
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 * @license    MIT License
 */

namespace Geocoder\Provider\Woosmap\Tests;

use Geocoder\Exception\InvalidCredentials;
use Geocoder\Exception\InvalidServerResponse;
use Geocoder\Exception\QuotaExceeded;
use Geocoder\Exception\UnsupportedOperation;
use Geocoder\IntegrationTest\BaseTestCase;
use Geocoder\Location;
use Geocoder\Model\Address;
use Geocoder\Model\AddressCollection;
use Geocoder\Provider\Woosmap\Woosmap;
use Geocoder\Query\GeocodeQuery;
use Geocoder\Query\ReverseQuery;
use Psr\Http\Message\RequestInterface;

/**
 * @internal
 *
 * @coversNothing
 */
class WoosmapTest extends BaseTestCase
{
    public function testGetName()
    {
        $provider = new Woosmap($this->getMockedHttpClient(), null, 'mock-api-key');
        $this->assertEquals('woosmap', $provider->getName());
    }

    public function testGeocodeWithLocalhostIPv4()
    {
        $this->expectException(UnsupportedOperation::class);
        $this->expectExceptionMessage('The Woosmap provider does not support IP addresses, only street addresses.');

        $provider = new Woosmap($this->getMockedHttpClient(), null, 'mock-api-key');
        $provider->geocodeQuery(GeocodeQuery::create('127.0.0.1'));
    }

    public function testGeocodeWithLocalhostIPv6()
    {
        $this->expectException(UnsupportedOperation::class);
        $this->expectExceptionMessage('The Woosmap provider does not support IP addresses, only street addresses.');

        $provider = new Woosmap($this->getMockedHttpClient(), null, 'mock-api-key');
        $provider->geocodeQuery(GeocodeQuery::create('::1'));
    }

    public function testGeocodeWithRealIp()
    {
        $this->expectException(UnsupportedOperation::class);
        $this->expectExceptionMessage('The Woosmap provider does not support IP addresses, only street addresses.');

        $provider = $this->getWoosmapProvider();
        $provider->geocodeQuery(GeocodeQuery::create('74.200.247.59'));
    }

    public function testGeocodeWithQuotaExceeded()
    {
        $this->expectException(QuotaExceeded::class);

        $provider = new Woosmap($this->getMockedHttpClient('{"message":"Daily quota has been reached"}', 429), null, 'mock-api-key');
        $provider->geocodeQuery(GeocodeQuery::create('10 avenue Gambetta, Paris, France'));
    }

    public function testGeocodeWithRealAddress()
    {
        if (!isset($_SERVER['WOOSMAP_PRIVATE_KEY'])) {
            $this->markTestSkipped('You need to configure the WOOSMAP_PRIVATE_KEY value in phpunit.xml');
        }

        $provider = new Woosmap($this->getHttpClient($_SERVER['WOOSMAP_PRIVATE_KEY']), null, $_SERVER['WOOSMAP_PRIVATE_KEY']);

        $results = $provider->geocodeQuery(GeocodeQuery::create('10 avenue Gambetta, Paris, France')->withLocale('fr-FR'));

        $this->assertInstanceOf(AddressCollection::class, $results);
        $this->assertCount(1, $results);

        /** @var Location $result */
        $result = $results->first();
        $this->assertInstanceOf(Address::class, $result);
        $this->assertEqualsWithDelta(48.8630462, $result->getCoordinates()->getLatitude(), 0.001);
        $this->assertEqualsWithDelta(2.3882487, $result->getCoordinates()->getLongitude(), 0.001);
        $this->assertEquals(10, $result->getStreetNumber());
        $this->assertEquals('Avenue Gambetta', $result->getStreetName());
        $this->assertEquals(75020, $result->getPostalCode());
        $this->assertEquals('Paris', $result->getLocality());
        $this->assertEquals('France', $result->getCountry()->getName());
        $this->assertEquals('FRA', $result->getCountry()->getCode());

        // not provided
        $this->assertNull($result->getTimezone());
    }

    public function testReverse()
    {
        $this->expectException(InvalidServerResponse::class);

        $provider = new Woosmap($this->getMockedHttpClient(), null, 'mock-api-key');
        $provider->reverseQuery(ReverseQuery::fromCoordinates(1, 2));
    }

    public function testReverseWithRealCoordinates()
    {
        $provider = $this->getWoosmapProvider();
        $query = ReverseQuery::fromCoordinates(48.8631507, 2.388911);
        $results = $provider->reverseQuery(ReverseQuery::fromCoordinates(48.8631507, 2.388911));

        $this->assertInstanceOf(AddressCollection::class, $results);
        $this->assertCount(5, $results);

        /** @var Location $result */
        $result = $results->first();
        $this->assertInstanceOf(Address::class, $result);
        $this->assertEquals(8, $result->getStreetNumber());
        $this->assertEquals('Avenue Gambetta', $result->getStreetName());
        $this->assertEquals(75020, $result->getPostalCode());
        $this->assertEquals('Paris', $result->getLocality());
        $this->assertEquals('France', $result->getCountry()->getName());
        $this->assertEquals('FRA', $result->getCountry()->getCode());
    }

    public function testReverseWithRealCoordinatesAndLocale()
    {
        $provider = $this->getWoosmapProvider();
        $results = $provider->reverseQuery(ReverseQuery::fromCoordinates(48.8631507, 2.388911)->withLocale('fr-FR'));

        $this->assertInstanceOf(AddressCollection::class, $results);
        $this->assertCount(5, $results);

        /** @var Location $result */
        $result = $results->first();
        $this->assertInstanceOf(Address::class, $result);
        $this->assertEquals(8, $result->getStreetNumber());
        $this->assertEquals('Avenue Gambetta', $result->getStreetName());
        $this->assertEquals(75020, $result->getPostalCode());
        $this->assertEquals('Paris', $result->getLocality());
        $this->assertEquals('France', $result->getCountry()->getName());
        $this->assertEquals('FRA', $result->getCountry()->getCode());
    }

    public function testGeocodeWithInvalidApiKey()
    {
        $this->expectException(InvalidCredentials::class);
        $this->expectExceptionMessage('API key is invalid https://api.woosmap.com/localities/geocode?address=10%20avenue%20Gambetta%2C%20Paris%2C%20France&limit=5&private_key=mock-api-key');

        $provider = new Woosmap($this->getMockedHttpClient('{"detail": "Incorrect authentication credentials. Please check or use a valid API Key"}'), null, 'mock-api-key');
        $provider->geocodeQuery(GeocodeQuery::create('10 avenue Gambetta, Paris, France'));
    }

    public function testGeocodeWithRealValidApiKey()
    {
        $provider = $this->getWoosmapProvider();
        $results = $provider->geocodeQuery(GeocodeQuery::create('Columbia University, New York'));

        $this->assertInstanceOf(AddressCollection::class, $results);
        $this->assertCount(5, $results);

        /** @var Location $result */
        $result = $results->first();
        $this->assertInstanceOf(Address::class, $result);
        $this->assertNotNull($result->getCoordinates()->getLatitude());
        $this->assertNotNull($result->getCoordinates()->getLongitude());
        $this->assertEquals('New York', $result->getLocality());
    }

    public function testGeocodeWithComponentFiltering()
    {
        $provider = $this->getWoosmapProvider();
        $query = GeocodeQuery::create('Sankt Petri')
            ->withData('components', [
                'country' => 'SE',
            ])
            ->withLocale('sv')
        ;

        $results = $provider->geocodeQuery($query);

        $this->assertInstanceOf(AddressCollection::class, $results);
        $this->assertCount(1, $results);

        /** @var Location $result */
        $result = $results->first();
        $this->assertInstanceOf(Address::class, $result);
        $this->assertEquals('Malmö', $result->getLocality());
        $this->assertNotNull($result->getCountry());
        $this->assertEquals('SWE', $result->getCountry()->getCode());
    }

    public function testCorctlySerializesComponents()
    {
        $uri = '';

        $provider = new Woosmap(
            $this->getMockedHttpClientCallback(
                function (RequestInterface $request) use (&$uri) {
                    $uri = (string) $request->getUri();
                }
            ),
            null,
            'test-api-key'
        );

        $query = GeocodeQuery::create('address')->withData('components', [
            'country' => 'SE',
        ]);

        try {
            $provider->geocodeQuery($query);
        } catch (InvalidServerResponse $e) {
        }

        $this->assertEquals(
            'https://api.woosmap.com/localities/geocode'
            .'?address=address'
            .'&components=country%3ASE&limit=5&private_key=test-api-key',
            $uri
        );
    }

    public function testCorrectlySetsComponents()
    {
        $uri = '';

        $provider = new Woosmap(
            $this->getMockedHttpClientCallback(
                function (RequestInterface $request) use (&$uri) {
                    $uri = (string) $request->getUri();
                }
            ),
            null,
            'test-api-key'
        );

        $query = GeocodeQuery::create('address')
            ->withData('components', 'country:SE')
        ;

        try {
            $provider->geocodeQuery($query);
        } catch (InvalidServerResponse $e) {
        }

        $this->assertEquals(
            'https://api.woosmap.com/localities/geocode'
            .'?address=address'
            .'&components=country%3ASE&limit=5&private_key=test-api-key',
            $uri
        );
    }

    public function testGeocodePostalTown()
    {
        $provider = $this->getWoosmapProvider();
        $results = $provider->geocodeQuery(GeocodeQuery::create('18000, France'));

        $this->assertInstanceOf(AddressCollection::class, $results);
        $this->assertCount(1, $results);

        /** @var Location $result */
        $result = $results->first();
        $this->assertInstanceOf(Address::class, $result);
        $this->assertEquals('Bourges', $result->getLocality());
    }

    /**
     * @dataProvider municipalityProvider
     */
    public function testGeocodeUsesMunicipalityAsLocality(string $json, string $expectedLocality, ?string $expectedSubLocality, string $expectedPostalCode)
    {
        $provider = new Woosmap($this->getMockedHttpClient($json), null, 'mock-api-key');
        $results = $provider->geocodeQuery(GeocodeQuery::create('address'));

        /** @var Location $result */
        $result = $results->first();
        $this->assertEquals($expectedLocality, $result->getLocality());
        $this->assertEquals($expectedSubLocality, $result->getSubLocality());
        $this->assertEquals($expectedPostalCode, $result->getPostalCode());
    }

    public function municipalityProvider(): array
    {
        return [
            'Marseille district' => [
                $this->buildLocalityResponse('15e Arrondissement', 'Marseille', '13015'),
                'Marseille',
                '15e Arrondissement',
                '13015',
            ],
            'Paris district' => [
                $this->buildLocalityResponse('Paris 15e Arrondissement', 'Paris', '75015'),
                'Paris',
                'Paris 15e Arrondissement',
                '75015',
            ],
            'City without municipality' => [
                $this->buildLocalityResponse('Nancy', null, '54000'),
                'Nancy',
                null,
                '54000',
            ],
            'City with identical municipality' => [
                $this->buildLocalityResponse('Nancy', 'Nancy', '54000'),
                'Nancy',
                null,
                '54000',
            ],
        ];
    }

    protected function getCacheDir()
    {
        if (isset($_SERVER['USE_CACHED_RESPONSES']) && true === $_SERVER['USE_CACHED_RESPONSES']) {
            return __DIR__.'/.cached_responses';
        }

        return null;
    }

    private function buildLocalityResponse(string $locality, ?string $municipality, string $postalCode): string
    {
        $components = [
            ['types' => ['country', 'administrative_area_level_0', 'division_level_0'], 'long_name' => 'France', 'short_name' => 'FR'],
        ];
        if (null !== $municipality) {
            $components[] = ['types' => ['administrative_area_level_2', 'municipality'], 'long_name' => $municipality, 'short_name' => $municipality];
        }
        $components[] = ['types' => ['locality'], 'long_name' => $locality, 'short_name' => $locality];
        $components[] = ['types' => ['postal_codes'], 'long_name' => [$postalCode], 'short_name' => [$postalCode]];

        return json_encode([
            'results' => [[
                'public_id' => 'mock-id',
                'types' => ['locality'],
                'formatted_address' => $locality,
                'address_components' => $components,
                'geometry' => ['location' => ['lat' => 43.353156, 'lng' => 5.364765], 'location_type' => 'GEOMETRIC_CENTER'],
            ]],
        ]);
    }

    private function getWoosmapProvider(): Woosmap
    {
        if (!isset($_SERVER['WOOSMAP_PRIVATE_KEY'])) {
            $this->markTestSkipped('You need to configure the WOOSMAP_PRIVATE_KEY value in phpunit.xml');
        }

        $provider = new Woosmap(
            $this->getHttpClient($_SERVER['WOOSMAP_PRIVATE_KEY']),
            null,
            $_SERVER['WOOSMAP_PRIVATE_KEY']
        );

        return $provider;
    }
}
