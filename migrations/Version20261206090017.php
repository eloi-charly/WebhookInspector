<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261206090017 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add allowed HTTP methods to endpoints';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE endpoint ADD COLUMN allowed_methods VARCHAR(20) DEFAULT \'ALL\' NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TEMPORARY TABLE __temp__endpoint AS SELECT id, name, created_at, expires_at, status FROM endpoint');
        $this->addSql('DROP TABLE endpoint');
        $this->addSql('CREATE TABLE endpoint (id BLOB NOT NULL, name VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, expires_at DATETIME NOT NULL, status VARCHAR(255) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('INSERT INTO endpoint (id, name, created_at, expires_at, status) SELECT id, name, created_at, expires_at, status FROM __temp__endpoint');
        $this->addSql('DROP TABLE __temp__endpoint');
    }
}
