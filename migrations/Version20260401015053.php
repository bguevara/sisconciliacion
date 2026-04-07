<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260401015053 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE bank_statement_record ADD banco_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE bank_statement_record ADD CONSTRAINT FK_AB4C3206CC04A73E FOREIGN KEY (banco_id) REFERENCES banco (id)');
        $this->addSql('CREATE INDEX IDX_AB4C3206CC04A73E ON bank_statement_record (banco_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE bank_statement_record DROP FOREIGN KEY FK_AB4C3206CC04A73E');
        $this->addSql('DROP INDEX IDX_AB4C3206CC04A73E ON bank_statement_record');
        $this->addSql('ALTER TABLE bank_statement_record DROP banco_id');
    }
}
