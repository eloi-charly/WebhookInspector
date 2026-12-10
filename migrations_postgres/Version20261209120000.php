<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Initial PostgreSQL schema.
 *
 * The development migrations target SQLite and contain SQLite-only SQL, so
 * production (PostgreSQL) uses this dedicated migration set instead. See
 * config/packages/doctrine_migrations.yaml.
 */
final class Version20261209120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the initial PostgreSQL schema';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE captured_request (id UUID NOT NULL, method VARCHAR(16) NOT NULL, path VARCHAR(2048) NOT NULL, header JSON NOT NULL, query_parameters JSON NOT NULL, ip_address VARCHAR(45) DEFAULT NULL, user_agent VARCHAR(1024) DEFAULT NULL, body TEXT NOT NULL, content_type VARCHAR(255) DEFAULT NULL, body_size INT NOT NULL, response_status INT NOT NULL, received_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, endpoint_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_CAPTURED_REQUEST_ENDPOINT ON captured_request (endpoint_id)');
        $this->addSql('CREATE INDEX IDX_CAPTURED_REQUEST_RECEIVED_AT ON captured_request (received_at)');
        $this->addSql('CREATE TABLE endpoint (id UUID NOT NULL, name VARCHAR(255) NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, expires_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, status VARCHAR(255) NOT NULL, allowed_methods VARCHAR(20) DEFAULT \'ALL\' NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE TABLE hmac_configuration (id UUID NOT NULL, name VARCHAR(255) NOT NULL, algorithm VARCHAR(16) NOT NULL, encoding VARCHAR(16) NOT NULL, signature_header VARCHAR(255) NOT NULL, prefix VARCHAR(255) DEFAULT NULL, encrypted_secret TEXT DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, endpoint_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_HMAC_CONFIGURATION_ENDPOINT ON hmac_configuration (endpoint_id)');
        $this->addSql('CREATE TABLE replay (id UUID NOT NULL, method VARCHAR(16) NOT NULL, destination_url VARCHAR(2048) NOT NULL, header JSON NOT NULL, body TEXT NOT NULL, response_status INT DEFAULT NULL, response_headers JSON DEFAULT NULL, response_body TEXT DEFAULT NULL, duration_ms INT DEFAULT NULL, error_type VARCHAR(32) DEFAULT NULL, error TEXT DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, captured_request_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_REPLAY_CAPTURED_REQUEST ON replay (captured_request_id)');
        $this->addSql('CREATE INDEX IDX_REPLAY_CREATED_AT ON replay (created_at)');
        $this->addSql('ALTER TABLE captured_request ADD FOREIGN KEY (endpoint_id) REFERENCES endpoint (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE hmac_configuration ADD FOREIGN KEY (endpoint_id) REFERENCES endpoint (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE replay ADD FOREIGN KEY (captured_request_id) REFERENCES captured_request (id) ON DELETE CASCADE NOT DEFERRABLE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE replay');
        $this->addSql('DROP TABLE hmac_configuration');
        $this->addSql('DROP TABLE captured_request');
        $this->addSql('DROP TABLE endpoint');
    }
}
