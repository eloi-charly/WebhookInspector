<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261207082608 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store response metadata and error types for replay attempts';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE replay ADD COLUMN response_headers CLOB DEFAULT NULL');
        $this->addSql('ALTER TABLE replay ADD COLUMN duration_ms INTEGER DEFAULT NULL');
        $this->addSql('ALTER TABLE replay ADD COLUMN error_type VARCHAR(32) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TEMPORARY TABLE __temp__replay AS SELECT id, method, destination_url, header, body, response_status, response_body, error, created_at, captured_request_id FROM replay');
        $this->addSql('DROP TABLE replay');
        $this->addSql('CREATE TABLE replay (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, method VARCHAR(16) NOT NULL, destination_url VARCHAR(2048) NOT NULL, header CLOB NOT NULL, body CLOB NOT NULL, response_status INTEGER DEFAULT NULL, response_body CLOB DEFAULT NULL, error CLOB DEFAULT NULL, created_at DATETIME NOT NULL, captured_request_id INTEGER NOT NULL, FOREIGN KEY (captured_request_id) REFERENCES captured_request (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('INSERT INTO replay (id, method, destination_url, header, body, response_status, response_body, error, created_at, captured_request_id) SELECT id, method, destination_url, header, body, response_status, response_body, error, created_at, captured_request_id FROM __temp__replay');
        $this->addSql('DROP TABLE __temp__replay');
        $this->addSql('CREATE INDEX IDX_REPLAY_CAPTURED_REQUEST ON replay (captured_request_id)');
        $this->addSql('CREATE INDEX IDX_REPLAY_CREATED_AT ON replay (created_at)');
    }
}
