<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260331221655 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE bank_statement_record (id INT AUTO_INCREMENT NOT NULL, fecha DATE DEFAULT NULL, referencia VARCHAR(255) DEFAULT NULL, descripcion LONGTEXT DEFAULT NULL, monto_bs NUMERIC(18, 2) DEFAULT NULL, estado_conciliacion VARCHAR(50) DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE depositor_record (id INT AUTO_INCREMENT NOT NULL, cedula_rif VARCHAR(50) DEFAULT NULL, fecha DATE DEFAULT NULL, monto NUMERIC(18, 2) DEFAULT NULL, descripcion LONGTEXT DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE sales_record (id INT AUTO_INCREMENT NOT NULL, fecha DATE DEFAULT NULL, nombre_razon_social VARCHAR(255) DEFAULT NULL, cedula_rif VARCHAR(50) DEFAULT NULL, monto_bs NUMERIC(18, 2) DEFAULT NULL, n_referencia VARCHAR(255) DEFAULT NULL, banco VARCHAR(50) DEFAULT NULL, estado_conciliacion VARCHAR(50) DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE bank_statement_record');
        $this->addSql('DROP TABLE depositor_record');
        $this->addSql('DROP TABLE sales_record');
    }
}
