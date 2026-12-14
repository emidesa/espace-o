<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261214151303 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Référentiel des catégories, sous-catégories, critères, options et poids';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE category (id INT UNSIGNED AUTO_INCREMENT NOT NULL, label VARCHAR(100) NOT NULL, slug VARCHAR(100) NOT NULL, illustration VARCHAR(255) NOT NULL, UNIQUE INDEX uniq_category_slug (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE criterion (id INT UNSIGNED AUTO_INCREMENT NOT NULL, label VARCHAR(100) NOT NULL, question VARCHAR(255) NOT NULL, UNIQUE INDEX uniq_criterion_label (label), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE criterion_option (id INT UNSIGNED AUTO_INCREMENT NOT NULL, label VARCHAR(100) NOT NULL, score SMALLINT UNSIGNED NOT NULL, criterion_id INT UNSIGNED NOT NULL, UNIQUE INDEX uniq_criterion_option_score (criterion_id, score), UNIQUE INDEX uniq_criterion_option_id_criterion (id, criterion_id), INDEX IDX_4901644797766307 (criterion_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE criterion_weight (weight SMALLINT UNSIGNED NOT NULL, subcategory_id INT UNSIGNED NOT NULL, criterion_id INT UNSIGNED NOT NULL, INDEX IDX_144A31B65DC6FE57 (subcategory_id), INDEX IDX_144A31B697766307 (criterion_id), PRIMARY KEY (subcategory_id, criterion_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE subcategory (id INT UNSIGNED AUTO_INCREMENT NOT NULL, label VARCHAR(100) NOT NULL, slug VARCHAR(100) NOT NULL, category_id INT UNSIGNED NOT NULL, UNIQUE INDEX uniq_subcategory_slug (slug), UNIQUE INDEX uniq_subcategory_label (category_id, label), INDEX IDX_DDCA44812469DE2 (category_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE criterion_option ADD CONSTRAINT FK_4901644797766307 FOREIGN KEY (criterion_id) REFERENCES criterion (id)');
        $this->addSql('ALTER TABLE criterion_weight ADD CONSTRAINT FK_144A31B65DC6FE57 FOREIGN KEY (subcategory_id) REFERENCES subcategory (id)');
        $this->addSql('ALTER TABLE criterion_weight ADD CONSTRAINT FK_144A31B697766307 FOREIGN KEY (criterion_id) REFERENCES criterion (id)');
        $this->addSql('ALTER TABLE subcategory ADD CONSTRAINT FK_DDCA44812469DE2 FOREIGN KEY (category_id) REFERENCES category (id)');

        $this->addSql('ALTER TABLE criterion_option ADD CONSTRAINT chk_criterion_option_score CHECK (score BETWEEN 1 AND 3)');
        $this->addSql('ALTER TABLE criterion_weight ADD CONSTRAINT chk_criterion_weight_weight CHECK (weight BETWEEN 1 AND 3)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE criterion_option DROP FOREIGN KEY FK_4901644797766307');
        $this->addSql('ALTER TABLE criterion_weight DROP FOREIGN KEY FK_144A31B65DC6FE57');
        $this->addSql('ALTER TABLE criterion_weight DROP FOREIGN KEY FK_144A31B697766307');
        $this->addSql('ALTER TABLE subcategory DROP FOREIGN KEY FK_DDCA44812469DE2');
        $this->addSql('DROP TABLE category');
        $this->addSql('DROP TABLE criterion');
        $this->addSql('DROP TABLE criterion_option');
        $this->addSql('DROP TABLE criterion_weight');
        $this->addSql('DROP TABLE subcategory');
    }
}
