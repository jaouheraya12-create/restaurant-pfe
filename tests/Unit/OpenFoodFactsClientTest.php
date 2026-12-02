<?php

namespace App\Tests\Unit;

use App\Entity\Ingredient;
use App\Service\OpenFoodFactsClient;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class OpenFoodFactsClientTest extends TestCase
{
    public function testFetchesAndSyncsProductAllergens(): void
    {
        $payload = json_encode([
            'status' => 1,
            'product' => [
                'product_name' => 'Semoule fine',
                'brands' => 'Marque Test',
                'allergens_tags' => ['en:gluten'],
                'traces_tags' => ['en:soybeans'],
            ],
        ], JSON_THROW_ON_ERROR);

        $httpClient = new MockHttpClient([new MockResponse($payload, ['http_code' => 200])]);
        $client = new OpenFoodFactsClient($httpClient, new ArrayAdapter(), new NullLogger());

        $ing = (new Ingredient())
            ->setName('Semoule')
            ->setBarcode('3038359002014')
            ->setAllergenStatus(Ingredient::ALLERGEN_STATUS_UNKNOWN);

        $updated = $client->syncIngredient($ing);
        $this->assertTrue($updated);
        $this->assertSame(Ingredient::ALLERGEN_STATUS_SYNCED, $ing->getAllergenStatus());
        $this->assertSame(['gluten'], $ing->getAllergens());
        $this->assertSame(['soybeans'], $ing->getTraces());
        $this->assertSame('Semoule fine', $ing->getOffProductName());
    }

    public function testManualAllergenEntryIsNeverOverwritten(): void
    {
        $httpClient = new MockHttpClient([]);
        $client = new OpenFoodFactsClient($httpClient, new ArrayAdapter(), new NullLogger());

        $ing = (new Ingredient())
            ->setName('Farine')
            ->setBarcode('3245412131919')
            ->setAllergens(['gluten'])
            ->setAllergenStatus(Ingredient::ALLERGEN_STATUS_MANUAL);

        $this->assertFalse($client->syncIngredient($ing));
        $this->assertSame(Ingredient::ALLERGEN_STATUS_MANUAL, $ing->getAllergenStatus());
        $this->assertSame(['gluten'], $ing->getAllergens());
    }

    public function testMissingProductOrAllergenDataSetsUnknownStatus(): void
    {
        $httpClient = new MockHttpClient([new MockResponse('{"status":0}', ['http_code' => 404])]);
        $client = new OpenFoodFactsClient($httpClient, new ArrayAdapter(), new NullLogger());

        $ing = (new Ingredient())
            ->setName('Produit Inconnu')
            ->setBarcode('0000000000000')
            ->setAllergenStatus(Ingredient::ALLERGEN_STATUS_UNKNOWN);

        $this->assertFalse($client->syncIngredient($ing));
        $this->assertSame(Ingredient::ALLERGEN_STATUS_UNKNOWN, $ing->getAllergenStatus());
    }
}
