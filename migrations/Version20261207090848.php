<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261207090848 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create HMAC configurations per endpoint';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE hmac_configuration (id BLOB NOT NULL, name VARCHAR(255) NOT NULL, algorithm VARCHAR(16) NOT NULL, encoding VARCHAR(16) NOT NULL, signature_header VARCHAR(255) NOT NULL, prefix VARCHAR(255) DEFAULT NULL, encrypted_secret CLOB DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, endpoint_id BLOB NOT NULL, PRIMARY KEY (id), FOREIGN KEY (endpoint_id) REFERENCES endpoint (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_HMAC_CONFIGURATION_ENDPOINT ON hmac_configuration (endpoint_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE hmac_configuration');
    }
}
