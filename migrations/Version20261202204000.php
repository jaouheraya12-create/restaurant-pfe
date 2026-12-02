<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202204000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création du schéma initial du restaurant (unités, ingrédients, fournisseurs, recettes, plats, menus, commandes, stocks, inventaires, utilisateurs)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE unit (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(16) NOT NULL, name VARCHAR(64) NOT NULL, family VARCHAR(20) NOT NULL, factor_to_base NUMERIC(12, 6) NOT NULL, is_base TINYINT(1) NOT NULL, UNIQUE INDEX UNIQ_DCBB0C5377153098 (code), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE app_user (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, full_name VARCHAR(120) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_88BDF3E9E7927C74 (email), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE supplier (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(150) NOT NULL, email VARCHAR(150) DEFAULT NULL, phone VARCHAR(50) DEFAULT NULL, lead_time_days INT NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE ingredient (id INT AUTO_INCREMENT NOT NULL, base_unit_id INT NOT NULL, name VARCHAR(150) NOT NULL, current_stock NUMERIC(12, 4) NOT NULL, alert_threshold NUMERIC(12, 4) NOT NULL, average_cost NUMERIC(10, 4) NOT NULL, barcode VARCHAR(64) DEFAULT NULL, brand VARCHAR(120) DEFAULT NULL, off_product_name VARCHAR(180) DEFAULT NULL, allergens JSON NOT NULL, traces JSON NOT NULL, allergen_status VARCHAR(20) NOT NULL, supplier_lead_time_days INT NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_6BAF787026C3B7E (base_unit_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE purchase_order (id INT AUTO_INCREMENT NOT NULL, supplier_id INT NOT NULL, reference VARCHAR(50) NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', received_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX UNIQ_21E210B2AEA34913 (reference), INDEX IDX_21E210B22ADD6D8C (supplier_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE purchase_order_line (id INT AUTO_INCREMENT NOT NULL, purchase_order_id INT NOT NULL, ingredient_id INT NOT NULL, unit_id INT NOT NULL, quantity NUMERIC(12, 4) NOT NULL, unit_price NUMERIC(10, 4) NOT NULL, INDEX IDX_A0C4A5F0A45D7E6A (purchase_order_id), INDEX IDX_A0C4A5F0933FE08C (ingredient_id), INDEX IDX_A0C4A5F0F8BD700D (unit_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE recipe (id INT AUTO_INCREMENT NOT NULL, yield_unit_id INT DEFAULT NULL, name VARCHAR(150) NOT NULL, is_sub_recipe TINYINT(1) NOT NULL, yield_quantity NUMERIC(12, 4) NOT NULL, instructions LONGTEXT DEFAULT NULL, INDEX IDX_DA88B1377D98A4D2 (yield_unit_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE recipe_line (id INT AUTO_INCREMENT NOT NULL, recipe_id INT NOT NULL, ingredient_id INT DEFAULT NULL, sub_recipe_id INT DEFAULT NULL, unit_id INT NOT NULL, quantity NUMERIC(12, 4) NOT NULL, INDEX IDX_D32ED04059D8A214 (recipe_id), INDEX IDX_D32ED040933FE08C (ingredient_id), INDEX IDX_D32ED04065D28C71 (sub_recipe_id), INDEX IDX_D32ED040F8BD700D (unit_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE dish (id INT AUTO_INCREMENT NOT NULL, recipe_id INT NOT NULL, name VARCHAR(150) NOT NULL, category VARCHAR(64) NOT NULL, selling_price NUMERIC(10, 2) NOT NULL, is_active TINYINT(1) NOT NULL, description LONGTEXT DEFAULT NULL, INDEX IDX_957D8CB859D8A214 (recipe_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE menu (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(150) NOT NULL, selling_price NUMERIC(10, 2) NOT NULL, is_active TINYINT(1) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE menu_item (id INT AUTO_INCREMENT NOT NULL, menu_id INT NOT NULL, slot_name VARCHAR(64) NOT NULL, INDEX IDX_D754D550CCD7E912 (menu_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE menu_item_dish (menu_item_id INT NOT NULL, dish_id INT NOT NULL, INDEX IDX_9D56D3FA9AB44FE0 (menu_item_id), INDEX IDX_9D56D3FA148EB0CB (dish_id), PRIMARY KEY(menu_item_id, dish_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE restaurant_order (id INT AUTO_INCREMENT NOT NULL, created_by_id INT DEFAULT NULL, table_number VARCHAR(32) NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_32E96E59B03A8386 (created_by_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE order_line (id INT AUTO_INCREMENT NOT NULL, order_id INT NOT NULL, dish_id INT NOT NULL, menu_id INT DEFAULT NULL, quantity INT NOT NULL, unit_price NUMERIC(10, 2) NOT NULL, unit_cost NUMERIC(10, 4) NOT NULL, status VARCHAR(20) NOT NULL, stock_deducted TINYINT(1) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_9CE58EE18D9F6D38 (order_id), INDEX IDX_9CE58EE1148EB0CB (dish_id), INDEX IDX_9CE58EE1CCD7E912 (menu_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE stock_movement (id INT AUTO_INCREMENT NOT NULL, ingredient_id INT NOT NULL, type VARCHAR(20) NOT NULL, quantity NUMERIC(12, 4) NOT NULL, unit_cost NUMERIC(10, 4) NOT NULL, waste_reason VARCHAR(32) DEFAULT NULL, reference_type VARCHAR(50) DEFAULT NULL, reference_id INT DEFAULT NULL, notes VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_BB1BC1B5933FE08C (ingredient_id), INDEX idx_stock_movement_type_date (type, created_at), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE inventory (id INT AUTO_INCREMENT NOT NULL, created_by_id INT DEFAULT NULL, reference VARCHAR(50) NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', validated_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX UNIQ_B12D4A36AEA34913 (reference), INDEX IDX_B12D4A36B03A8386 (created_by_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE inventory_line (id INT AUTO_INCREMENT NOT NULL, inventory_id INT NOT NULL, ingredient_id INT NOT NULL, theoretical_quantity NUMERIC(12, 4) NOT NULL, counted_quantity NUMERIC(12, 4) NOT NULL, discrepancy NUMERIC(12, 4) NOT NULL, INDEX IDX_88D8D85D9EEA759 (inventory_id), INDEX IDX_88D8D85D933FE08C (ingredient_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('ALTER TABLE ingredient ADD CONSTRAINT FK_6BAF787026C3B7E FOREIGN KEY (base_unit_id) REFERENCES unit (id)');
        $this->addSql('ALTER TABLE purchase_order ADD CONSTRAINT FK_21E210B22ADD6D8C FOREIGN KEY (supplier_id) REFERENCES supplier (id)');
        $this->addSql('ALTER TABLE purchase_order_line ADD CONSTRAINT FK_A0C4A5F0A45D7E6A FOREIGN KEY (purchase_order_id) REFERENCES purchase_order (id)');
        $this->addSql('ALTER TABLE purchase_order_line ADD CONSTRAINT FK_A0C4A5F0933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)');
        $this->addSql('ALTER TABLE purchase_order_line ADD CONSTRAINT FK_A0C4A5F0F8BD700D FOREIGN KEY (unit_id) REFERENCES unit (id)');
        $this->addSql('ALTER TABLE recipe ADD CONSTRAINT FK_DA88B1377D98A4D2 FOREIGN KEY (yield_unit_id) REFERENCES unit (id)');
        $this->addSql('ALTER TABLE recipe_line ADD CONSTRAINT FK_D32ED04059D8A214 FOREIGN KEY (recipe_id) REFERENCES recipe (id)');
        $this->addSql('ALTER TABLE recipe_line ADD CONSTRAINT FK_D32ED040933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)');
        $this->addSql('ALTER TABLE recipe_line ADD CONSTRAINT FK_D32ED04065D28C71 FOREIGN KEY (sub_recipe_id) REFERENCES recipe (id)');
        $this->addSql('ALTER TABLE recipe_line ADD CONSTRAINT FK_D32ED040F8BD700D FOREIGN KEY (unit_id) REFERENCES unit (id)');
        $this->addSql('ALTER TABLE dish ADD CONSTRAINT FK_957D8CB859D8A214 FOREIGN KEY (recipe_id) REFERENCES recipe (id)');
        $this->addSql('ALTER TABLE menu_item ADD CONSTRAINT FK_D754D550CCD7E912 FOREIGN KEY (menu_id) REFERENCES menu (id)');
        $this->addSql('ALTER TABLE menu_item_dish ADD CONSTRAINT FK_9D56D3FA9AB44FE0 FOREIGN KEY (menu_item_id) REFERENCES menu_item (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE menu_item_dish ADD CONSTRAINT FK_9D56D3FA148EB0CB FOREIGN KEY (dish_id) REFERENCES dish (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE restaurant_order ADD CONSTRAINT FK_32E96E59B03A8386 FOREIGN KEY (created_by_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE order_line ADD CONSTRAINT FK_9CE58EE18D9F6D38 FOREIGN KEY (order_id) REFERENCES restaurant_order (id)');
        $this->addSql('ALTER TABLE order_line ADD CONSTRAINT FK_9CE58EE1148EB0CB FOREIGN KEY (dish_id) REFERENCES dish (id)');
        $this->addSql('ALTER TABLE order_line ADD CONSTRAINT FK_9CE58EE1CCD7E912 FOREIGN KEY (menu_id) REFERENCES menu (id)');
        $this->addSql('ALTER TABLE stock_movement ADD CONSTRAINT FK_BB1BC1B5933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)');
        $this->addSql('ALTER TABLE inventory ADD CONSTRAINT FK_B12D4A36B03A8386 FOREIGN KEY (created_by_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE inventory_line ADD CONSTRAINT FK_88D8D85D9EEA759 FOREIGN KEY (inventory_id) REFERENCES inventory (id)');
        $this->addSql('ALTER TABLE inventory_line ADD CONSTRAINT FK_88D8D85D933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE inventory_line');
        $this->addSql('DROP TABLE inventory');
        $this->addSql('DROP TABLE stock_movement');
        $this->addSql('DROP TABLE order_line');
        $this->addSql('DROP TABLE restaurant_order');
        $this->addSql('DROP TABLE menu_item_dish');
        $this->addSql('DROP TABLE menu_item');
        $this->addSql('DROP TABLE menu');
        $this->addSql('DROP TABLE dish');
        $this->addSql('DROP TABLE recipe_line');
        $this->addSql('DROP TABLE recipe');
        $this->addSql('DROP TABLE purchase_order_line');
        $this->addSql('DROP TABLE purchase_order');
        $this->addSql('DROP TABLE ingredient');
        $this->addSql('DROP TABLE supplier');
        $this->addSql('DROP TABLE app_user');
        $this->addSql('DROP TABLE unit');
    }
}
