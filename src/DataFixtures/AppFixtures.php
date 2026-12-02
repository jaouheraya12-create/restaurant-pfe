<?php

namespace App\DataFixtures;

use App\Entity\Dish;
use App\Entity\Ingredient;
use App\Entity\Menu;
use App\Entity\MenuItem;
use App\Entity\Order;
use App\Entity\OrderLine;
use App\Entity\PurchaseOrder;
use App\Entity\PurchaseOrderLine;
use App\Entity\Recipe;
use App\Entity\RecipeLine;
use App\Entity\StockMovement;
use App\Entity\Supplier;
use App\Entity\Unit;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        // 1. Units
        $unitG = (new Unit())->setCode('g')->setName('Gramme')->setFamily(Unit::FAMILY_MASS)->setFactorToBase('1.000000')->setIsBase(true);
        $unitKg = (new Unit())->setCode('kg')->setName('Kilogramme')->setFamily(Unit::FAMILY_MASS)->setFactorToBase('1000.000000')->setIsBase(false);
        $unitMl = (new Unit())->setCode('ml')->setName('Millilitre')->setFamily(Unit::FAMILY_VOLUME)->setFactorToBase('1.000000')->setIsBase(true);
        $unitL = (new Unit())->setCode('l')->setName('Litre')->setFamily(Unit::FAMILY_VOLUME)->setFactorToBase('1000.000000')->setIsBase(false);
        $unitPiece = (new Unit())->setCode('piece')->setName('Pièce')->setFamily(Unit::FAMILY_PIECE)->setFactorToBase('1.000000')->setIsBase(true);

        foreach ([$unitG, $unitKg, $unitMl, $unitL, $unitPiece] as $u) {
            $manager->persist($u);
        }

        // 2. Demo Users (password: password123)
        $serveur = (new User())->setEmail('serveur@restaurant.local')->setFullName('Karim Serveur')->setRoles([User::ROLE_SERVEUR]);
        $serveur->setPassword($this->passwordHasher->hashPassword($serveur, 'password123'));

        $cuisine = (new User())->setEmail('cuisine@restaurant.local')->setFullName('Fatima Chef Cuisine')->setRoles([User::ROLE_CUISINE]);
        $cuisine->setPassword($this->passwordHasher->hashPassword($cuisine, 'password123'));

        $gerant = (new User())->setEmail('gerant@restaurant.local')->setFullName('Nadia Gérante')->setRoles([User::ROLE_GERANT]);
        $gerant->setPassword($this->passwordHasher->hashPassword($gerant, 'password123'));

        foreach ([$serveur, $cuisine, $gerant] as $user) {
            $manager->persist($user);
        }

        // 3. Suppliers
        $suppliers = [];
        $supplierData = [
            ['Atlas Primeurs', 'contact@atlas-primeurs.ma', '+212 522 10 20 30', 1],
            ['Boucherie Royale', 'commandes@boucherie-royale.ma', '+212 522 40 50 60', 2],
            ['Marée Fraîche', 'ventes@maree-fraiche.ma', '+212 522 70 80 90', 1],
            ['Épicerie Orientale & Épices', 'pro@epices-orient.ma', '+212 522 11 22 33', 3],
            ['Crèmerie & Boissons du Sud', 'livraison@cremerie-sud.ma', '+212 522 44 55 66', 2],
        ];
        foreach ($supplierData as [$name, $email, $phone, $lead]) {
            $s = (new Supplier())->setName($name)->setEmail($email)->setPhone($phone)->setLeadTimeDays($lead);
            $manager->persist($s);
            $suppliers[] = $s;
        }

        // 4. 50 Ingredients
        // [key, name, unit, stock, threshold, avgCostPerBaseUnit, leadDays, allergens, status, barcode]
        $ingredientsSpec = [
            ['poulet', 'Blanc de poulet', $unitG, '12000.0000', '2000.0000', '0.0650', 2, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['agneau', 'Épaule d\'agneau', $unitG, '8000.0000', '1500.0000', '0.1100', 2, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['boeuf', 'Bavette de boeuf', $unitG, '7500.0000', '1500.0000', '0.1200', 2, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['boeuf_hache', 'Boeuf haché', $unitG, '6000.0000', '1200.0000', '0.0950', 2, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['saumon', 'Pavé de saumon frais', $unitG, '4500.0000', '1000.0000', '0.1600', 1, ['poisson'], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['merguez', 'Merguez artisanales', $unitG, '4000.0000', '800.0000', '0.0850', 2, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['semoule', 'Semoule de blé fine', $unitG, '15000.0000', '3000.0000', '0.0150', 3, ['gluten'], Ingredient::ALLERGEN_STATUS_SYNCED, '3038359002014'],
            ['riz_arborio', 'Riz Arborio', $unitG, '6000.0000', '1000.0000', '0.0250', 3, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['farine', 'Farine de blé T55', $unitG, '10000.0000', '2000.0000', '0.0100', 3, ['gluten'], Ingredient::ALLERGEN_STATUS_SYNCED, '3245412131919'],
            ['pate_brick', 'Feuilles de brick', $unitPiece, '120.0000', '25.0000', '0.2500', 2, ['gluten'], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['pain_burger', 'Pain burger brioché', $unitPiece, '60.0000', '15.0000', '0.6000', 1, ['gluten', 'lait', 'oeufs', 'sesame'], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['tomate', 'Tomates fraîches', $unitG, '14000.0000', '3000.0000', '0.0120', 1, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['oignon', 'Oignons jaunes', $unitG, '12000.0000', '2500.0000', '0.0090', 1, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['ail', 'Ail frais', $unitG, '2000.0000', '400.0000', '0.0300', 2, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['carotte', 'Carottes', $unitG, '9000.0000', '2000.0000', '0.0100', 1, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['courgette', 'Courgettes', $unitG, '7000.0000', '1500.0000', '0.0140', 1, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['aubergine', 'Aubergines', $unitG, '5000.0000', '1200.0000', '0.0160', 1, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['pomme_terre', 'Pommes de terre', $unitG, '18000.0000', '4000.0000', '0.0080', 1, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['pois_chiche', 'Pois chiches secs', $unitG, '6000.0000', '1000.0000', '0.0220', 3, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['lentilles', 'Lentilles vertes', $unitG, '4000.0000', '800.0000', '0.0200', 3, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['champignon', 'Champignons de Paris', $unitG, '3500.0000', '800.0000', '0.0320', 1, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['concombre', 'Concombres', $unitG, '4000.0000', '800.0000', '0.0130', 1, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['salade', 'Laitue romaine', $unitG, '3500.0000', '800.0000', '0.0180', 1, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['citron_confit', 'Citrons confits', $unitG, '2500.0000', '500.0000', '0.0450', 3, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['olive_verte', 'Olives vertes dénoyautées', $unitG, '3000.0000', '600.0000', '0.0350', 3, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['coriandre', 'Coriandre fraîche', $unitG, '1500.0000', '300.0000', '0.0250', 1, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['persil', 'Persil plat', $unitG, '1500.0000', '300.0000', '0.0250', 1, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['menthe', 'Menthe fraîche', $unitG, '2000.0000', '400.0000', '0.0200', 1, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['cumin', 'Cumin moulu', $unitG, '1000.0000', '200.0000', '0.0500', 3, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['paprika', 'Paprika doux', $unitG, '1000.0000', '200.0000', '0.0450', 3, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['gingembre', 'Gingembre moulu', $unitG, '800.0000', '150.0000', '0.0550', 3, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['cannelle', 'Cannelle moulue', $unitG, '800.0000', '150.0000', '0.0600', 3, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['safran', 'Safran en filaments', $unitG, '80.0000', '15.0000', '4.5000', 4, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['sel', 'Sel fin', $unitG, '5000.0000', '1000.0000', '0.0030', 3, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['poivre', 'Poivre noir', $unitG, '1000.0000', '200.0000', '0.0500', 3, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['huile_olive', 'Huile d\'olive vierge', $unitMl, '12000.0000', '2500.0000', '0.0110', 2, [], Ingredient::ALLERGEN_STATUS_SYNCED, '3270190207924'],
            ['beurre', 'Beurre doux', $unitG, '5000.0000', '1000.0000', '0.0420', 2, ['lait'], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['creme', 'Crème fraîche liquide', $unitMl, '6000.0000', '1500.0000', '0.0080', 2, ['lait'], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['lait', 'Lait entier', $unitMl, '8000.0000', '2000.0000', '0.0015', 2, ['lait'], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['cheddar', 'Cheddar affiné', $unitG, '2500.0000', '500.0000', '0.0550', 2, ['lait'], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['fromage_frais', 'Fromage frais aux herbes', $unitG, '2500.0000', '500.0000', '0.0480', 2, ['lait'], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['mascarpone', 'Mascarpone', $unitG, '2000.0000', '500.0000', '0.0520', 2, ['lait'], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['oeuf', 'Oeufs frais', $unitPiece, '180.0000', '36.0000', '0.2200', 2, ['oeufs'], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['sucre', 'Sucre en poudre', $unitG, '8000.0000', '1500.0000', '0.0090', 3, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['miel', 'Miel de fleurs', $unitG, '2500.0000', '500.0000', '0.0650', 3, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['amande', 'Amandes effilées / poudre', $unitG, '3000.0000', '600.0000', '0.0750', 3, ['fruits à coque'], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['biscuit_cuillere', 'Biscuits à la cuillère', $unitG, '1500.0000', '400.0000', '0.0350', 3, ['gluten', 'oeufs'], Ingredient::ALLERGEN_STATUS_UNKNOWN, '3017620422003'],
            ['the_vert', 'Thé vert Gunpowder', $unitG, '1200.0000', '250.0000', '0.0400', 3, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['orange', 'Oranges à jus', $unitG, '10000.0000', '2500.0000', '0.0110', 1, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['cafe_grains', 'Café en grains', $unitG, '2500.0000', '500.0000', '0.0650', 3, [], Ingredient::ALLERGEN_STATUS_UNKNOWN, null],
            ['eau_minerale', 'Bouteille eau minérale 50cl', $unitPiece, '96.0000', '24.0000', '0.3500', 2, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['pomme', 'Pommes Golden', $unitG, '4000.0000', '800.0000', '0.0140', 1, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['fraise', 'Fraises fraîches', $unitG, '2500.0000', '500.0000', '0.0280', 1, [], Ingredient::ALLERGEN_STATUS_MANUAL, null],
            ['celeri', 'Céleri branche', $unitG, '2000.0000', '400.0000', '0.0150', 1, ['céleri'], Ingredient::ALLERGEN_STATUS_MANUAL, null],
        ];

        /** @var array<string, Ingredient> $ing */
        $ing = [];
        foreach ($ingredientsSpec as [$key, $name, $unit, $stock, $thresh, $cost, $lead, $allergens, $status, $barcode]) {
            $item = (new Ingredient())
                ->setName($name)
                ->setBaseUnit($unit)
                ->setCurrentStock($stock)
                ->setAlertThreshold($thresh)
                ->setAverageCost($cost)
                ->setSupplierLeadTimeDays($lead)
                ->setAllergens($allergens)
                ->setAllergenStatus($status)
                ->setBarcode($barcode);
            $manager->persist($item);
            $ing[$key] = $item;
        }

        // 5. Base Preparations (4 sub-recipes)
        $subSauceTomate = (new Recipe())->setName('Sauce Tomate Maison')->setIsSubRecipe(true)->setYieldQuantity('1000.0000')->setYieldUnit($unitG)
            ->addLine((new RecipeLine())->setIngredient($ing['tomate'])->setUnit($unitG)->setQuantity('800.0000'))
            ->addLine((new RecipeLine())->setIngredient($ing['oignon'])->setUnit($unitG)->setQuantity('150.0000'))
            ->addLine((new RecipeLine())->setIngredient($ing['ail'])->setUnit($unitG)->setQuantity('20.0000'))
            ->addLine((new RecipeLine())->setIngredient($ing['huile_olive'])->setUnit($unitMl)->setQuantity('50.0000'))
            ->addLine((new RecipeLine())->setIngredient($ing['sel'])->setUnit($unitG)->setQuantity('10.0000'));
        $manager->persist($subSauceTomate);

        $subFondVolaille = (new Recipe())->setName('Fond de Volaille')->setIsSubRecipe(true)->setYieldQuantity('1000.0000')->setYieldUnit($unitMl)
            ->addLine((new RecipeLine())->setIngredient($ing['poulet'])->setUnit($unitG)->setQuantity('250.0000'))
            ->addLine((new RecipeLine())->setIngredient($ing['carotte'])->setUnit($unitG)->setQuantity('150.0000'))
            ->addLine((new RecipeLine())->setIngredient($ing['oignon'])->setUnit($unitG)->setQuantity('100.0000'))
            ->addLine((new RecipeLine())->setIngredient($ing['celeri'])->setUnit($unitG)->setQuantity('80.0000'));
        $manager->persist($subFondVolaille);

        $subChermoula = (new Recipe())->setName('Chermoula Marocaine')->setIsSubRecipe(true)->setYieldQuantity('500.0000')->setYieldUnit($unitG)
            ->addLine((new RecipeLine())->setIngredient($ing['coriandre'])->setUnit($unitG)->setQuantity('100.0000'))
            ->addLine((new RecipeLine())->setIngredient($ing['persil'])->setUnit($unitG)->setQuantity('80.0000'))
            ->addLine((new RecipeLine())->setIngredient($ing['ail'])->setUnit($unitG)->setQuantity('30.0000'))
            ->addLine((new RecipeLine())->setIngredient($ing['cumin'])->setUnit($unitG)->setQuantity('20.0000'))
            ->addLine((new RecipeLine())->setIngredient($ing['paprika'])->setUnit($unitG)->setQuantity('20.0000'))
            ->addLine((new RecipeLine())->setIngredient($ing['huile_olive'])->setUnit($unitMl)->setQuantity('250.0000'));
        $manager->persist($subChermoula);

        $subPateSablee = (new Recipe())->setName('Pâte Sablée Amande')->setIsSubRecipe(true)->setYieldQuantity('500.0000')->setYieldUnit($unitG)
            ->addLine((new RecipeLine())->setIngredient($ing['farine'])->setUnit($unitG)->setQuantity('250.0000'))
            ->addLine((new RecipeLine())->setIngredient($ing['beurre'])->setUnit($unitG)->setQuantity('125.0000'))
            ->addLine((new RecipeLine())->setIngredient($ing['sucre'])->setUnit($unitG)->setQuantity('80.0000'))
            ->addLine((new RecipeLine())->setIngredient($ing['amande'])->setUnit($unitG)->setQuantity('50.0000'))
            ->addLine((new RecipeLine())->setIngredient($ing['oeuf'])->setUnit($unitPiece)->setQuantity('1.0000'));
        $manager->persist($subPateSablee);

        // Helper closure to create Dish + Recipe
        $createDish = function (string $name, string $category, string $price, array $lines, string $desc = '') use ($manager): Dish {
            $recipe = (new Recipe())->setName('Recette: ' . $name)->setIsSubRecipe(false)->setYieldQuantity('1.0000');
            foreach ($lines as [$target, $unit, $qty, $isSub]) {
                $rl = (new RecipeLine())->setUnit($unit)->setQuantity($qty);
                if ($isSub) {
                    $rl->setSubRecipe($target);
                } else {
                    $rl->setIngredient($target);
                }
                $recipe->addLine($rl);
            }
            $manager->persist($recipe);

            $dish = (new Dish())
                ->setName($name)
                ->setCategory($category)
                ->setSellingPrice($price)
                ->setRecipe($recipe)
                ->setDescription($desc)
                ->setIsActive(true);
            $manager->persist($dish);

            return $dish;
        };

        // 6. 20 Dishes (Moroccan & Classic)
        $harira = $createDish('Harira Marocaine', Dish::CATEGORY_STARTER, '6.50', [
            [$subSauceTomate, $unitG, '150.0000', true],
            [$ing['pois_chiche'], $unitG, '50.0000', false],
            [$ing['lentilles'], $unitG, '40.0000', false],
            [$ing['coriandre'], $unitG, '10.0000', false],
            [$ing['celeri'], $unitG, '20.0000', false],
        ], 'Soupe traditionnelle marocaine aux pois chiches, lentilles et coriandre.');

        $zaalouk = $createDish('Zaalouk d\'Aubergines', Dish::CATEGORY_STARTER, '6.00', [
            [$ing['aubergine'], $unitG, '200.0000', false],
            [$subSauceTomate, $unitG, '100.0000', true],
            [$subChermoula, $unitG, '40.0000', true],
        ], 'Caviar d\'aubergines grillées à la chermoula et sauce tomate.');

        $briouates = $createDish('Briouates au Fromage', Dish::CATEGORY_STARTER, '7.50', [
            [$ing['pate_brick'], $unitPiece, '3.0000', false],
            [$ing['fromage_frais'], $unitG, '90.0000', false],
            [$ing['persil'], $unitG, '10.0000', false],
        ], 'Triangles croustillants au fromage frais et fines herbes.');

        $saladeMarocaine = $createDish('Salade Marocaine Fraîche', Dish::CATEGORY_STARTER, '5.50', [
            [$ing['tomate'], $unitG, '120.0000', false],
            [$ing['concombre'], $unitG, '100.0000', false],
            [$ing['oignon'], $unitG, '30.0000', false],
            [$ing['olive_verte'], $unitG, '30.0000', false],
            [$ing['huile_olive'], $unitMl, '20.0000', false],
        ], 'Tomates, concombres, oignons rouges et olives vertes.');

        $tajinePoulet = $createDish('Tajine Poulet Citron Confit', Dish::CATEGORY_MAIN, '15.50', [
            [$ing['poulet'], $unitG, '250.0000', false],
            [$ing['citron_confit'], $unitG, '40.0000', false],
            [$ing['olive_verte'], $unitG, '40.0000', false],
            [$ing['oignon'], $unitG, '80.0000', false],
            [$subChermoula, $unitG, '50.0000', true],
            [$ing['safran'], $unitG, '0.2000', false],
        ], 'Tajine mijoté au poulet fermier, citrons confits et olives vertes.');

        $couscousRoyal = $createDish('Couscous Royal', Dish::CATEGORY_MAIN, '19.50', [
            [$ing['semoule'], $unitG, '180.0000', false],
            [$ing['agneau'], $unitG, '150.0000', false],
            [$ing['merguez'], $unitG, '100.0000', false],
            [$ing['carotte'], $unitG, '80.0000', false],
            [$ing['courgette'], $unitG, '80.0000', false],
            [$ing['pois_chiche'], $unitG, '60.0000', false],
            [$subFondVolaille, $unitMl, '200.0000', true],
        ], 'Semoule fine, épaule d\'agneau, merguez et légumes du marché.');

        $pastillaPoulet = $createDish('Pastilla au Poulet & Amandes', Dish::CATEGORY_MAIN, '17.00', [
            [$ing['poulet'], $unitG, '200.0000', false],
            [$ing['pate_brick'], $unitPiece, '4.0000', false],
            [$ing['amande'], $unitG, '45.0000', false],
            [$ing['oeuf'], $unitPiece, '1.0000', false],
            [$ing['cannelle'], $unitG, '3.0000', false],
            [$ing['miel'], $unitG, '15.0000', false],
        ], 'Feuilleté sucré-salé au poulet, amandes torréfiées et cannelle.');

        $keftaTajine = $createDish('Tajine Kefta aux Oeufs', Dish::CATEGORY_MAIN, '14.50', [
            [$ing['boeuf_hache'], $unitG, '200.0000', false],
            [$subSauceTomate, $unitG, '180.0000', true],
            [$ing['oeuf'], $unitPiece, '2.0000', false],
            [$ing['cumin'], $unitG, '4.0000', false],
            [$ing['persil'], $unitG, '10.0000', false],
        ], 'Boulettes de boeuf épicées mijotées dans notre sauce tomate maison.');

        $steakFrites = $createDish('Bavette de Boeuf & Frites', Dish::CATEGORY_MAIN, '18.50', [
            [$ing['boeuf'], $unitG, '220.0000', false],
            [$ing['pomme_terre'], $unitG, '250.0000', false],
            [$ing['beurre'], $unitG, '20.0000', false],
            [$ing['salade'], $unitG, '50.0000', false],
        ], 'Bavette grillée, beurre maître d\'hôtel et frites maison.');

        $saumonCreme = $createDish('Pavé de Saumon Sauce Crème', Dish::CATEGORY_MAIN, '20.00', [
            [$ing['saumon'], $unitG, '200.0000', false],
            [$ing['creme'], $unitMl, '80.0000', false],
            [$ing['riz_arborio'], $unitG, '120.0000', false],
            [$subFondVolaille, $unitMl, '100.0000', true],
        ], 'Pavé de saumon rôti sur peau, risotto crémeux.');

        $burgerMaison = $createDish('Burger Maison Cheddar', Dish::CATEGORY_MAIN, '16.00', [
            [$ing['pain_burger'], $unitPiece, '1.0000', false],
            [$ing['boeuf_hache'], $unitG, '160.0000', false],
            [$ing['cheddar'], $unitG, '40.0000', false],
            [$ing['salade'], $unitG, '30.0000', false],
            [$ing['tomate'], $unitG, '40.0000', false],
            [$ing['pomme_terre'], $unitG, '180.0000', false],
        ], 'Pain brioché, steak haché frais, cheddar affiné et frites.');

        $risottoChampignons = $createDish('Risotto aux Champignons', Dish::CATEGORY_MAIN, '15.00', [
            [$ing['riz_arborio'], $unitG, '140.0000', false],
            [$ing['champignon'], $unitG, '120.0000', false],
            [$subFondVolaille, $unitMl, '250.0000', true],
            [$ing['beurre'], $unitG, '25.0000', false],
            [$ing['creme'], $unitMl, '40.0000', false],
        ], 'Risotto crémeux aux champignons de Paris et fond de volaille.');

        $pouletRoti = $createDish('Suprême de Poulet Rôti', Dish::CATEGORY_MAIN, '15.00', [
            [$ing['poulet'], $unitG, '220.0000', false],
            [$ing['pomme_terre'], $unitG, '200.0000', false],
            [$subFondVolaille, $unitMl, '100.0000', true],
            [$ing['beurre'], $unitG, '15.0000', false],
        ], 'Suprême rôti au jus réduit et pommes sautées.');

        $tiramisu = $createDish('Tiramisu Classique', Dish::CATEGORY_DESSERT, '7.50', [
            [$ing['mascarpone'], $unitG, '100.0000', false],
            [$ing['oeuf'], $unitPiece, '1.0000', false],
            [$ing['biscuit_cuillere'], $unitG, '50.0000', false],
            [$ing['sucre'], $unitG, '25.0000', false],
            [$ing['cafe_grains'], $unitG, '10.0000', false],
        ], 'Crème mascarpone onctueuse et biscuits imbibés au café.');

        $cremeBrulee = $createDish('Crème Brûlée Vanille', Dish::CATEGORY_DESSERT, '7.00', [
            [$ing['creme'], $unitMl, '120.0000', false],
            [$ing['lait'], $unitMl, '40.0000', false],
            [$ing['oeuf'], $unitPiece, '2.0000', false],
            [$ing['sucre'], $unitG, '30.0000', false],
        ], 'Crème prise caramélisée à la cassonade.');

        $tarteletteAmande = $createDish('Tartelette Amande & Pomme', Dish::CATEGORY_DESSERT, '7.00', [
            [$subPateSablee, $unitG, '100.0000', true],
            [$ing['pomme'], $unitG, '120.0000', false],
            [$ing['miel'], $unitG, '15.0000', false],
        ], 'Pâte sablée aux amandes, pommes caramélisées au miel.');

        $saladeFruits = $createDish('Salade de Fruits Frais', Dish::CATEGORY_DESSERT, '6.00', [
            [$ing['orange'], $unitG, '100.0000', false],
            [$ing['pomme'], $unitG, '80.0000', false],
            [$ing['fraise'], $unitG, '70.0000', false],
            [$ing['menthe'], $unitG, '5.0000', false],
        ], 'Fruits de saison ciselés à la menthe fraîche.');

        $theMenthe = $createDish('Thé à la Menthe Marocain', Dish::CATEGORY_DRINK, '3.50', [
            [$ing['the_vert'], $unitG, '8.0000', false],
            [$ing['menthe'], $unitG, '15.0000', false],
            [$ing['sucre'], $unitG, '15.0000', false],
        ], 'Thé vert infusé à la menthe fraîche.');

        $jusOrange = $createDish('Jus d\'Orange Pressé', Dish::CATEGORY_DRINK, '4.50', [
            [$ing['orange'], $unitG, '300.0000', false],
        ], 'Oranges pressées minute.');

        $eauMinerale = $createDish('Eau Minérale 50cl', Dish::CATEGORY_DRINK, '2.50', [
            [$ing['eau_minerale'], $unitPiece, '1.0000', false],
        ], 'Bouteille 50cl.');

        // 7. 2 Composed Menus
        $menuMarocain = (new Menu())->setName('Menu Découverte Marocain')->setSellingPrice('26.00')->setIsActive(true);
        $menuMarocain->addItem((new MenuItem())->setSlotName('Entrée')->addDish($harira)->addDish($zaalouk)->addDish($briouates));
        $menuMarocain->addItem((new MenuItem())->setSlotName('Plat')->addDish($tajinePoulet)->addDish($couscousRoyal)->addDish($pastillaPoulet));
        $menuMarocain->addItem((new MenuItem())->setSlotName('Dessert')->addDish($tarteletteAmande)->addDish($saladeFruits));
        $manager->persist($menuMarocain);

        $menuBistrot = (new Menu())->setName('Menu Bistrot')->setSellingPrice('24.00')->setIsActive(true);
        $menuBistrot->addItem((new MenuItem())->setSlotName('Entrée')->addDish($saladeMarocaine)->addDish($briouates));
        $menuBistrot->addItem((new MenuItem())->setSlotName('Plat')->addDish($steakFrites)->addDish($saumonCreme)->addDish($burgerMaison));
        $menuBistrot->addItem((new MenuItem())->setSlotName('Dessert')->addDish($tiramisu)->addDish($cremeBrulee));
        $manager->persist($menuBistrot);

        // 8. Sample PurchaseOrder (received)
        $po = (new PurchaseOrder())
            ->setReference('PO-2026-0001')
            ->setSupplier($suppliers[0])
            ->setStatus(PurchaseOrder::STATUS_RECEIVED)
            ->setReceivedAt(new \DateTimeImmutable('-3 days'));
        $po->addLine((new PurchaseOrderLine())->setIngredient($ing['tomate'])->setUnit($unitKg)->setQuantity('15.0000')->setUnitPrice('12.0000'));
        $po->addLine((new PurchaseOrderLine())->setIngredient($ing['poulet'])->setUnit($unitKg)->setQuantity('12.0000')->setUnitPrice('65.0000'));
        $manager->persist($po);

        // 9. Past Orders + StockMovements (last 10 days for dashboard analytics)
        $popularDishes = [$tajinePoulet, $couscousRoyal, $pastillaPoulet, $burgerMaison, $steakFrites, $saumonCreme, $harira, $tiramisu, $theMenthe];
        for ($d = 10; $d >= 1; $d--) {
            $date = new \DateTimeImmutable("-{$d} days");
            $order = (new Order())
                ->setTableNumber('T' . (($d % 6) + 1))
                ->setStatus(Order::STATUS_CLOSED)
                ->setCreatedBy($serveur)
                ->setCreatedAt($date);

            $dishA = $popularDishes[$d % count($popularDishes)];
            $dishB = $popularDishes[($d + 3) % count($popularDishes)];

            $lineA = (new OrderLine())
                ->setDish($dishA)
                ->setQuantity(2)
                ->setUnitPrice($dishA->getSellingPrice())
                ->setUnitCost('4.2000')
                ->setStatus(OrderLine::STATUS_SERVED)
                ->setStockDeducted(true)
                ->setCreatedAt($date);
            $lineB = (new OrderLine())
                ->setDish($dishB)
                ->setQuantity(1)
                ->setUnitPrice($dishB->getSellingPrice())
                ->setUnitCost('3.5000')
                ->setStatus(OrderLine::STATUS_SERVED)
                ->setStockDeducted(true)
                ->setCreatedAt($date);

            $order->addLine($lineA)->addLine($lineB);
            $manager->persist($order);

            // Sample consumption movements for replenishment calculation
            foreach (['poulet' => '-450.0000', 'semoule' => '-360.0000', 'tomate' => '-500.0000', 'boeuf' => '-220.0000', 'saumon' => '-200.0000'] as $k => $qty) {
                $mv = (new StockMovement())
                    ->setIngredient($ing[$k])
                    ->setType(StockMovement::TYPE_CONSUMPTION)
                    ->setQuantity($qty)
                    ->setUnitCost($ing[$k]->getAverageCost())
                    ->setReferenceType('Order')
                    ->setNotes('Consommation service J-' . $d)
                    ->setCreatedAt($date);
                $manager->persist($mv);
            }
        }

        // Sample waste movement
        $waste = (new StockMovement())
            ->setIngredient($ing['fraise'])
            ->setType(StockMovement::TYPE_LOSS)
            ->setQuantity('-200.0000')
            ->setUnitCost($ing['fraise']->getAverageCost())
            ->setWasteReason(StockMovement::REASON_EXPIRY)
            ->setNotes('Barquette abîmée')
            ->setCreatedAt(new \DateTimeImmutable('-2 days'));
        $manager->persist($waste);

        $manager->flush();
    }
}
