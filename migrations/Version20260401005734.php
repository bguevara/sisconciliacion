<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260401005734 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE banco (id INT AUTO_INCREMENT NOT NULL, codigo_banco VARCHAR(10) NOT NULL, nombre_banco VARCHAR(255) NOT NULL, activo TINYINT(1) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE depositor_record ADD banco_id INT DEFAULT NULL, ADD mes_pago VARCHAR(20) DEFAULT NULL');
        $this->addSql('ALTER TABLE depositor_record ADD CONSTRAINT FK_A6B56CBCCC04A73E FOREIGN KEY (banco_id) REFERENCES banco (id)');
        $this->addSql('CREATE INDEX IDX_A6B56CBCCC04A73E ON depositor_record (banco_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE depositor_record DROP FOREIGN KEY FK_A6B56CBCCC04A73E');
        $this->addSql('DROP TABLE banco');
        $this->addSql('DROP INDEX IDX_A6B56CBCCC04A73E ON depositor_record');
        $this->addSql('ALTER TABLE depositor_record DROP banco_id, DROP mes_pago');
    }
}
