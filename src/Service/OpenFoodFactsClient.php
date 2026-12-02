<?php

namespace App\Service;

use App\Entity\Ingredient;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class OpenFoodFactsClient
{
    private const BASE_URL = 'https://world.openfoodfacts.org/api/v2/product/';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly CacheInterface $cache,
        private readonly LoggerInterface $logger,
        #[Autowire('%env(OPENFOODFACTS_USER_AGENT)%')]
        private readonly string $userAgent = 'RestaurantPFE/1.0 (contact@restaurant-pfe.local)',
    ) {
    }

    /**
     * @return array{name: string, brand: ?string, allergens: list<string>, traces: list<string>, hasAllergenData: bool}|null
     */
    public function fetchProduct(string $barcode): ?array
    {
        $barcode = preg_replace('/[^0-9]/', '', $barcode) ?? '';
        if ($barcode === '') {
            return null;
        }

        $cacheKey = 'off_product_' . $barcode;

        return $this->cache->get($cacheKey, function (ItemInterface $item) use ($barcode): ?array {
            $item->expiresAfter(86400);

            try {
                $response = $this->httpClient->request('GET', self::BASE_URL . $barcode . '.json', [
                    'timeout' => 5.0,
                    'headers' => [
                        'User-Agent' => $this->userAgent,
                        'Accept' => 'application/json',
                    ],
                ]);

                if ($response->getStatusCode() !== 200) {
                    return null;
                }

                $data = $response->toArray(false);
                if (($data['status'] ?? 0) !== 1 || !isset($data['product']) || !is_array($data['product'])) {
                    return null;
                }

                $product = $data['product'];
                $hasAllergenData = array_key_exists('allergens_tags', $product) && is_array($product['allergens_tags']);

                return [
                    'name' => (string) ($product['product_name'] ?? $product['product_name_fr'] ?? ''),
                    'brand' => isset($product['brands']) ? (string) $product['brands'] : null,
                    'allergens' => $this->normalizeTags($product['allergens_tags'] ?? []),
                    'traces' => $this->normalizeTags($product['traces_tags'] ?? []),
                    'hasAllergenData' => $hasAllergenData,
                ];
            } catch (\Throwable $e) {
                $this->logger->warning('Erreur Open Food Facts pour le code-barres {barcode}: {message}', [
                    'barcode' => $barcode,
                    'message' => $e->getMessage(),
                ]);

                return null;
            }
        });
    }

    public function syncIngredient(Ingredient $ingredient): bool
    {
        $barcode = $ingredient->getBarcode();
        if ($barcode === null || trim($barcode) === '') {
            return false;
        }

        // Manual entry always takes priority
        if ($ingredient->getAllergenStatus() === Ingredient::ALLERGEN_STATUS_MANUAL) {
            return false;
        }

        $product = $this->fetchProduct($barcode);
        if ($product === null) {
            $ingredient->setAllergenStatus(Ingredient::ALLERGEN_STATUS_UNKNOWN);

            return false;
        }

        if ($product['name'] !== '') {
            $ingredient->setOffProductName($product['name']);
        }
        if ($product['brand'] !== null) {
            $ingredient->setBrand($product['brand']);
        }

        if (!$product['hasAllergenData']) {
            // Never treat missing allergen data as "allergen-free"
            $ingredient->setAllergenStatus(Ingredient::ALLERGEN_STATUS_UNKNOWN);

            return true;
        }

        $ingredient->setAllergens($product['allergens']);
        $ingredient->setTraces($product['traces']);
        $ingredient->setAllergenStatus(Ingredient::ALLERGEN_STATUS_SYNCED);

        return true;
    }

    /**
     * @param array<mixed> $tags
     * @return list<string>
     */
    private function normalizeTags(array $tags): array
    {
        $result = [];
        foreach ($tags as $tag) {
            if (!is_string($tag) || $tag === '') {
                continue;
            }
            $clean = preg_replace('/^[a-z]{2}:/', '', strtolower(trim($tag))) ?? $tag;
            $result[] = str_replace('-', ' ', $clean);
        }

        return array_values(array_unique($result));
    }
}
