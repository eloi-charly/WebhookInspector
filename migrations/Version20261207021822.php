<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261207021822 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store captured request bodies, response status and endpoint relation';
    }

    public function up(Schema $schema): void
    {
        // The previous captured_request table was never populated by the application.
        // It cannot be linked to an endpoint, so old rows are discarded.
        $this->addSql('DELETE FROM captured_request');
        $this->addSql('CREATE TEMPORARY TABLE __temp__captured_request AS SELECT id, method, path, header, query_parameters, ip_address, user_agent, body_size, received_at FROM captured_request');
        $this->addSql('DROP TABLE captured_request');
        $this->addSql('CREATE TABLE captured_request (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, method VARCHAR(16) NOT NULL, path VARCHAR(2048) NOT NULL, header CLOB NOT NULL, query_parameters CLOB NOT NULL, ip_address VARCHAR(45) DEFAULT NULL, user_agent VARCHAR(1024) DEFAULT NULL, body_size INTEGER NOT NULL, received_at DATETIME NOT NULL, body CLOB NOT NULL, content_type VARCHAR(255) DEFAULT NULL, response_status INTEGER NOT NULL, endpoint_id BLOB NOT NULL, FOREIGN KEY (endpoint_id) REFERENCES endpoint (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('INSERT INTO captured_request (id, method, path, header, query_parameters, ip_address, user_agent, body_size, received_at) SELECT id, method, path, header, query_parameters, ip_address, user_agent, body_size, received_at FROM __temp__captured_request');
        $this->addSql('DROP TABLE __temp__captured_request');
        $this->addSql('CREATE INDEX IDX_CAPTURED_REQUEST_ENDPOINT ON captured_request (endpoint_id)');
        $this->addSql('CREATE INDEX IDX_CAPTURED_REQUEST_RECEIVED_AT ON captured_request (received_at)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TEMPORARY TABLE __temp__captured_request AS SELECT id, method, path, header, query_parameters, ip_address, user_agent, body_size, received_at FROM captured_request');
        $this->addSql('DROP TABLE captured_request');
        $this->addSql('CREATE TABLE captured_request (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, method VARCHAR(255) NOT NULL, path VARCHAR(255) NOT NULL, header CLOB NOT NULL, query_parameters CLOB NOT NULL, ip_address VARCHAR(255) NOT NULL, user_agent VARCHAR(255) NOT NULL, body_size VARCHAR(255) NOT NULL, received_at DATETIME NOT NULL)');
        $this->addSql('INSERT INTO captured_request (id, method, path, header, query_parameters, ip_address, user_agent, body_size, received_at) SELECT id, method, path, header, query_parameters, ip_address, user_agent, body_size, received_at FROM __temp__captured_request');
        $this->addSql('DROP TABLE __temp__captured_request');
    }
}
