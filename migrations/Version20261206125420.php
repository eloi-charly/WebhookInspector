<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261206125420 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add captured requests and allow endpoints without expiration';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE captured_request (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, method VARCHAR(255) NOT NULL, path VARCHAR(255) NOT NULL, header CLOB NOT NULL, query_parameters CLOB NOT NULL, ip_address VARCHAR(255) NOT NULL, user_agent VARCHAR(255) NOT NULL, body_size VARCHAR(255) NOT NULL, received_at DATETIME NOT NULL)');
        $this->addSql('CREATE TEMPORARY TABLE __temp__endpoint AS SELECT id, name, created_at, expires_at, status, allowed_methods FROM endpoint');
        $this->addSql('DROP TABLE endpoint');
        $this->addSql('CREATE TABLE endpoint (id BLOB NOT NULL, name VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, expires_at DATETIME DEFAULT NULL, status VARCHAR(255) NOT NULL, allowed_methods VARCHAR(20) DEFAULT \'ALL\' NOT NULL, PRIMARY KEY (id))');
        $this->addSql('INSERT INTO endpoint (id, name, created_at, expires_at, status, allowed_methods) SELECT id, name, created_at, expires_at, status, allowed_methods FROM __temp__endpoint');
        $this->addSql('DROP TABLE __temp__endpoint');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE captured_request');
        $this->addSql('CREATE TEMPORARY TABLE __temp__endpoint AS SELECT id, name, created_at, expires_at, status, allowed_methods FROM endpoint');
        $this->addSql('DROP TABLE endpoint');
        $this->addSql('CREATE TABLE endpoint (id BLOB NOT NULL, name VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, expires_at DATETIME NOT NULL, status VARCHAR(255) NOT NULL, allowed_methods VARCHAR(20) DEFAULT \'ALL\' NOT NULL, PRIMARY KEY (id))');
        $this->addSql('INSERT INTO endpoint (id, name, created_at, expires_at, status, allowed_methods) SELECT id, name, created_at, expires_at, status, allowed_methods FROM __temp__endpoint');
        $this->addSql('DROP TABLE __temp__endpoint');
    }
}
