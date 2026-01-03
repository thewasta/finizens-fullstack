<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260103013220 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create portfolios and portfolio_allocations tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE portfolios (id INT PRIMARY KEY, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)');
        $this->addSql('CREATE TABLE portfolio_allocations (portfolio_id INT NOT NULL, allocation_id INT NOT NULL, shares INT NOT NULL, PRIMARY KEY (portfolio_id, allocation_id), FOREIGN KEY (portfolio_id) REFERENCES portfolios(id) ON DELETE CASCADE)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE portfolio_allocations');
        $this->addSql('DROP TABLE portfolios');
    }
}
